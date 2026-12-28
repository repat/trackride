<?php

namespace App\Models\Traits\Methods;

trait RouteImportTokenMethods
{
    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
