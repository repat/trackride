<?php

namespace App\Models\Traits\Methods;

trait CompanySettingMethods
{
    public function hasMailConfig(): bool
    {
        return $this->mail_enabled
            && ! empty($this->mail_host)
            && ! empty($this->mail_username)
            && ! empty($this->mail_from_address);
    }
}
