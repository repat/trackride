<?php

namespace App\Http\Middleware;

use App\Models\DriverDevice;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if ($bearer === null || $bearer === '') {
            return $this->unauthorized();
        }

        $device = DriverDevice::query()
            ->where('token_hash', hash('sha256', $bearer))
            ->with(['driver', 'company'])
            ->first();

        if ($device === null || ! $device->isUsable() || $device->driver === null) {
            return $this->unauthorized();
        }

        if ($device->company?->isSuspended()) {
            return $this->unauthorized('Company is suspended.');
        }

        $request->attributes->set('device', $device);
        $request->attributes->set('driver', $device->driver);
        app(TenantContext::class)->setTenant((int) $device->company_id);

        if ($device->last_seen_at === null || $device->last_seen_at->lt(now()->subMinute())) {
            $device->forceFill([
                'last_seen_at' => now(),
                'last_ip_address' => $request->ip(),
            ])->saveQuietly();
        }

        return $next($request);
    }

    protected function unauthorized(string $message = 'Invalid or revoked device token.'): Response
    {
        return response()->json([
            'error' => ['code' => 'invalid_device_token', 'message' => $message],
        ], 401);
    }
}
