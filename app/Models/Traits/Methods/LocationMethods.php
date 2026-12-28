<?php

namespace App\Models\Traits\Methods;

trait LocationMethods
{
    public function isFresh(int $maxAgeSeconds = 120): bool
    {
        return $this->received_at !== null && $this->received_at->gt(now()->subSeconds($maxAgeSeconds));
    }
}
