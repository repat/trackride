<?php

namespace App\Models\Traits\Methods;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait AuditEventMethods
{
    public static function record(string $actorType, ?int $actorId, string $action, ?Model $subject = null, ?array $metadata = null, ?int $companyId = null): static
    {
        return static::create([
            'company_id' => $companyId ?? app(TenantContext::class)->companyId(),
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
