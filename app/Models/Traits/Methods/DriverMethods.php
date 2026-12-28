<?php

namespace App\Models\Traits\Methods;

trait DriverMethods
{
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
