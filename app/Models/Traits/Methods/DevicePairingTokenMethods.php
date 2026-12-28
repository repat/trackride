<?php

namespace App\Models\Traits\Methods;

trait DevicePairingTokenMethods
{
    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
