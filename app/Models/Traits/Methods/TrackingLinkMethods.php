<?php

namespace App\Models\Traits\Methods;

trait TrackingLinkMethods
{
    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
