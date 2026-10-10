<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the sync device token on the cloud if it doesn't exist yet.
 *
 * Does NOT rotate the token on subsequent runs. The token is stable
 * across deploys so the tablet's .env doesn't have to be updated after
 * every push. If the token ever needs to change, delete the device row
 * and redeploy — the seeder will create a fresh one and print the new
 * plaintext to the log.
 *
 * Because the plaintext is only ever shown once, this seeder prints it
 * to the deploy log. Copy it into the tablet's .env on first setup.
 */
class CloudDeviceSeeder extends Seeder
{
    public function run(): void
    {
        $deviceId = 'tablet-1';

        $existing = Device::where('device_id', $deviceId)->first();

        if ($existing) {
            $this->command->line('');
            $this->command->line('===============================================');
            $this->command->line('  Device '.$deviceId.' already exists.');
            $this->command->line('  Token unchanged. (Delete the row to rotate.)');
            $this->command->line('===============================================');
            $this->command->line('');
            return;
        }

        $token = Device::generateToken();

        Device::create([
            'device_id' => $deviceId,
            'name' => 'Stall Tablet',
            'token' => Hash::make($token),
            'is_active' => true,
        ]);

        $this->printToken($token, 'NEW');
    }

    private function printToken(string $token, string $kind): void
    {
        $this->command->line('');
        $this->command->line('===============================================');
        $this->command->line("  DEVICE TOKEN ({$kind}) — copy this now:");
        $this->command->line("  {$token}");
        $this->command->line('===============================================');
        $this->command->line('');
    }
}