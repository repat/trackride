<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\DriverDevice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function log(string $action, ?Model $subject = null, ?array $metadata = null, ?int $companyId = null): AuditEvent
    {
        [$actorType, $actorId] = $this->actor();

        return AuditEvent::record($actorType, $actorId, $action, $subject, $metadata, $companyId);
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    protected function actor(): array
    {
        $device = request()?->attributes->get('device');
        if ($device instanceof DriverDevice) {
            return ['device', $device->id];
        }

        $user = Auth::user();
        if ($user !== null) {
            return ['user', $user->id];
        }

        return ['system', null];
    }
}
