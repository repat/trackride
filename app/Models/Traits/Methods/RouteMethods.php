<?php

namespace App\Models\Traits\Methods;

use App\Enums\RouteStatus;
use App\Models\Stop;

trait RouteMethods
{
    public function currentStop(): ?Stop
    {
        return $this->stops->first(fn (Stop $stop): bool => ! $stop->isFinal());
    }

    public function nextStopAfter(?Stop $current): ?Stop
    {
        if ($current === null) {
            return null;
        }

        return $this->stops->first(fn (Stop $stop): bool => $stop->position > $current->position && ! $stop->isFinal());
    }

    public function isActive(): bool
    {
        return $this->status === RouteStatus::ACTIVE;
    }
}
