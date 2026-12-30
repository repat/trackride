<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the active tenancy mode for CompanyScope.
 *
 * Modes: tenant (fixed company_id), platform (cross-company metadata only),
 * system (console/installer — unscoped, callers set company_id explicitly),
 * public (single tracking-token resolution). Explicit mode set by middleware
 * wins; otherwise falls back to the authenticated principal.
 */
class TenantContext
{
    public const MODE_TENANT = 'tenant';

    public const MODE_PLATFORM = 'platform';

    public const MODE_SYSTEM = 'system';

    public const MODE_PUBLIC = 'public';

    private ?string $mode = null;

    private ?int $companyId = null;

    public function setTenant(int $companyId): void
    {
        $this->mode = self::MODE_TENANT;
        $this->companyId = $companyId;
    }

    public function setPlatform(): void
    {
        $this->mode = self::MODE_PLATFORM;
        $this->companyId = null;
    }

    public function setSystem(): void
    {
        $this->mode = self::MODE_SYSTEM;
        $this->companyId = null;
    }

    public function setPublic(): void
    {
        $this->mode = self::MODE_PUBLIC;
        $this->companyId = null;
    }

    public function clear(): void
    {
        $this->mode = null;
        $this->companyId = null;
    }

    public function mode(): string
    {
        if ($this->mode !== null) {
            return $this->mode;
        }

        $device = request()?->attributes->get('device');
        if ($device !== null) {
            return self::MODE_TENANT;
        }

        $user = Auth::user();
        if ($user !== null) {
            return $user->role === UserRole::PLATFORM_ADMIN ? self::MODE_PLATFORM : self::MODE_TENANT;
        }

        return self::MODE_SYSTEM;
    }

    public function companyId(): ?int
    {
        if ($this->mode === self::MODE_TENANT) {
            return $this->companyId;
        }

        if ($this->mode !== null) {
            return null;
        }

        $device = request()?->attributes->get('device');
        if ($device !== null) {
            return $device->company_id;
        }

        $user = Auth::user();
        if ($user !== null && $user->role !== UserRole::PLATFORM_ADMIN) {
            return $user->company_id;
        }

        return null;
    }

    public function isTenant(): bool
    {
        return $this->mode() === self::MODE_TENANT;
    }
}
