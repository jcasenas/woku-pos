<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates the sync API. Expects:
 *
 *     Authorization: Bearer <token>
 *
 * On success, the resolved Device is attached to the request as
 * `$request->device` so controllers can reference it.
 */
class AuthenticateSyncDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json([
                'error' => 'Missing or malformed Authorization header.',
            ], 401);
        }

        $token = substr($header, 7);

        if ($token === '') {
            return response()->json(['error' => 'Empty bearer token.'], 401);
        }

        $device = Device::findByToken($token);

        if (! $device) {
            return response()->json(['error' => 'Invalid or inactive device token.'], 401);
        }

        $device->touchLastSeen();

        $request->attributes->set('device', $device);

        return $next($request);
    }
}