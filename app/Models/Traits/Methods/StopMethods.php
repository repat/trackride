<?php

namespace App\Models\Traits\Methods;

use App\Enums\StopStatus;
use App\Enums\VisibilityMode;
use App\Models\CompanySetting;

trait StopMethods
{
    public function isFinal(): bool
    {
        return in_array($this->status, [StopStatus::COMPLETED, StopStatus::SKIPPED, StopStatus::CANCELLED], true);
    }

    public function effectiveVisibility(CompanySetting $settings): VisibilityMode
    {
        if ($this->visibility_mode !== null) {
            return $this->visibility_mode;
        }

        return $settings->customer_visibility_default;
    }
}
