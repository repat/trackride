<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_visibility_default' => ['nullable', 'in:private,queue,eta,live'],
            'live_location_enabled' => ['nullable', 'boolean'],
            'show_driver_name' => ['nullable', 'boolean'],
            'location_history_enabled' => ['nullable', 'boolean'],
            'location_retention_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'tracking_link_ttl_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'default_service_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'default_travel_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_url' => ['nullable', 'url', 'max:255'],
            'map_tile_url' => ['nullable', 'string', 'max:500'],
            'geocoding_enabled' => ['nullable', 'boolean'],
            'mail_enabled' => ['nullable', 'boolean'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
