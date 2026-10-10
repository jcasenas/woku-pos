<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates (or rotates) the sync device token on the cloud.
 *
 * Because the plaintext token is only ever shown once, this seeder
 * prints it to the deploy log every time it runs — that's the only
 * way to retrieve it on a host without SSH access.
 *
 * Behavior:
 *   - First run: creates the device, prints the new token.
 *   - Subsequent runs: rotates the token (new plaintext, same device
 *     row), prints the new token. This means the OLD token stops
 *     working — any live tablet will need updating.
 *
 * If you'd rather NOT rotate on every deploy, change the `if`
 * branch below to just log "already exists" and return.
 */
class CloudDeviceSeeder extends Seeder
{
    public function run(): void
    {
        $deviceId = 'tablet-1';

        $existing = Device::where('device_id', $deviceId)->first();

        if ($existing) {
            // Rotate the token. Comment this branch out if you don't
            // want the token to change on every deploy.
            $token = Device::generateToken();

            $existing->update([
                'token' => Hash::make($token),
                'is_active' => true,
            ]);

            $this->printToken($token, 'ROTATED');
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