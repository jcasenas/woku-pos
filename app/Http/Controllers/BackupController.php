<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only. Backups are MySQL dumps, gzip-compressed, stored on
 * the configured backup disk. The owner can trigger one on demand
 * and download any previous one for off-site safekeeping.
 */
class BackupController extends Controller
{
    public function __construct(private BackupService $service)
    {
    }

    public function index(): View
    {
        return view('backups.index', [
            'backups' => Backup::with('createdBy')->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $backup = $this->service->create($request->user());
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }

        return back()->with('status', "Backup created: {$backup->filename}");
    }

    public function download(Backup $backup): StreamedResponse
    {
        try {
            $content = $this->service->read($backup);
        } catch (\Throwable $e) {
            abort(404, $e->getMessage());
        }

        return response()->streamDownload(
            fn () => print($content),
            $backup->filename,
            ['Content-Type' => 'application/gzip'],
        );
    }

    public function destroy(Backup $backup): RedirectResponse
    {
        $this->service->delete($backup);

        return back()->with('status', 'Backup deleted.');
    }
}