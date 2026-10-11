<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BackupService
{
    public const RETENTION = 30;

    public function create(User $user): Backup
    {
        $filename = 'woku-' . now()->format('Y-m-d-His') . '.sql.gz';
        $tmp = storage_path('app/' . $filename);

        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' && $this->hasMysqldump()) {
            $this->dumpWithMysqldump($tmp);
        } else {
            $this->dumpWithPhp($driver, $tmp);
        }

        if (! file_exists($tmp) || filesize($tmp) === 0) {
            throw new RuntimeException('Backup produced an empty file. Check DB credentials.');
        }

        $size = filesize($tmp);
        $storagePath = 'backups/' . $filename;

        Storage::disk($this->disk())->put($storagePath, file_get_contents($tmp));
        @unlink($tmp);

        $backup = Backup::create([
            'filename'   => $filename,
            'path'       => $storagePath,
            'size'       => $size,
            'created_by' => $user->user_id,
        ]);

        AuditLog::record(
            $user->user_id,
            'backup.created',
            "Created database backup {$filename} (" . Backup::formatBytes($size) . ')',
        );

        $this->prune();

        return $backup;
    }

    public function delete(Backup $backup): void
    {
        $disk = $this->disk();

        if (Storage::disk($disk)->exists($backup->path)) {
            Storage::disk($disk)->delete($backup->path);
        }

        $backup->delete();

        AuditLog::record(
            auth()->id(),
            'backup.deleted',
            "Deleted database backup {$backup->filename}",
        );
    }

    public function read(Backup $backup): string
    {
        $disk = $this->disk();

        if (! Storage::disk($disk)->exists($backup->path)) {
            throw new RuntimeException('Backup file is no longer on the server.');
        }

        return Storage::disk($disk)->get($backup->path);
    }

    private function disk(): string
    {
        return config('backup.disk', 'local');
    }

    private function hasMysqldump(): bool
    {
        $output = [];
        exec('which mysqldump 2>&1', $output, $code);

        if ($code !== 0) {
            // Windows: `where` instead of `which`
            exec('where mysqldump 2>&1', $output, $code);
        }

        return $code === 0;
    }

    private function dumpWithMysqldump(string $target): void
    {
        $db = config('database.connections.mysql');

        $cmd = sprintf(
            'mysqldump --single-transaction --quick --lock-tables=false '
            . '--routines --triggers --add-drop-table '
            . '-h %s -P %s -u %s -p%s %s | gzip -9 > %s',
            escapeshellarg($db['host']),
            escapeshellarg((string) $db['port']),
            escapeshellarg($db['username']),
            escapeshellarg($db['password']),
            escapeshellarg($db['database']),
            escapeshellarg($target),
        );

        $output = [];
        exec($cmd, $output, $code);

        if ($code !== 0) {
            throw new RuntimeException('mysqldump failed: ' . implode("\n", $output));
        }
    }

    /**
     * Pure-PHP fallback. Works for both MySQL and SQLite.
     */
    private function dumpWithPhp(string $driver, string $target): void
    {
        $handle = gzopen($target, 'wb9');

        if (! $handle) {
            throw new RuntimeException('Could not open backup file for writing.');
        }

        try {
            gzwrite($handle, $this->preamble($driver));

            $tables = $this->listTables($driver);

            foreach ($tables as $table) {
                gzwrite($handle, "\n-- Table: {$table}\n");
                gzwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

                $create = $this->createStatement($driver, $table);
                gzwrite($handle, $create . ";\n\n");

                $this->writeRows($handle, $driver, $table);
            }

            gzwrite($handle, $this->postamble($driver));
        } finally {
            gzclose($handle);
        }
    }

    private function preamble(string $driver): string
    {
        if ($driver === 'mysql') {
            return "SET FOREIGN_KEY_CHECKS=0;\n\n";
        }

        return "PRAGMA foreign_keys=OFF;\n\n";
    }

    private function postamble(string $driver): string
    {
        if ($driver === 'mysql') {
            return "\nSET FOREIGN_KEY_CHECKS=1;\n";
        }

        return "\nPRAGMA foreign_keys=ON;\n";
    }

    /**
     * @return string[]
     */
    private function listTables(string $driver): array
    {
        if ($driver === 'mysql') {
            return array_map(
                fn ($row) => array_values((array) $row)[0],
                DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'),
            );
        }

        if ($driver === 'sqlite') {
            return array_map(
                fn ($row) => $row->name,
                DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"),
            );
        }

        throw new RuntimeException("Backup not supported for DB driver: {$driver}");
    }

    private function createStatement(string $driver, string $table): string
    {
        if ($driver === 'mysql') {
            $result = DB::select("SHOW CREATE TABLE `{$table}`");
            return array_values((array) $result[0])[1];
        }

        // SQLite
        $result = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
        return $result[0]->sql ?? "CREATE TABLE `{$table}` (...)";
    }

    private function writeRows($handle, string $driver, string $table): void
    {
        if ($driver === 'sqlite') {
            // SQLite requires an explicit column list for INSERTs
            $columns = array_map(
                fn ($col) => $col->name,
                DB::select("PRAGMA table_info(`{$table}`)"),
            );

            if (empty($columns)) {
                return;
            }

            $columnList = '`' . implode('`, `', $columns) . '`';

            foreach (DB::table($table)->cursor() as $row) {
                $values = array_map(
                    fn ($v) => $this->sqlValue($v),
                    array_map(fn ($c) => $row->{$c} ?? null, $columns),
                );

                gzwrite($handle, "INSERT INTO `{$table}` ({$columnList}) VALUES (" . implode(', ', $values) . ");\n");
            }

            return;
        }

        // MySQL: no explicit column list needed, but include one for safety
        $columns = DB::getSchemaBuilder()->getColumnListing($table);
        if (empty($columns)) {
            return;
        }

        $columnList = '`' . implode('`, `', $columns) . '`';

        foreach (DB::table($table)->cursor() as $row) {
            $values = array_map(
                fn ($v) => $this->sqlValue($v),
                array_map(fn ($c) => $row->{$c} ?? null, $columns),
            );

            gzwrite($handle, "INSERT INTO `{$table}` ({$columnList}) VALUES (" . implode(', ', $values) . ");\n");
        }
    }

    private function sqlValue(mixed $value): string
    {
        if (is_null($value)) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        // String: escape backslash and single quote, wrap in quotes.
        return "'" . str_replace(
            ["\\", "'"],
            ["\\\\", "''"],
            (string) $value,
        ) . "'";
    }

    private function prune(): void
    {
        $excess = Backup::orderByDesc('id')
            ->skip(self::RETENTION)
            ->take(PHP_INT_MAX)
            ->get();

        foreach ($excess as $old) {
            if (Storage::disk($this->disk())->exists($old->path)) {
                Storage::disk($this->disk())->delete($old->path);
            }

            $old->delete();
        }
    }
}