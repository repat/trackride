<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStopRequest extends FormRequest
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
            'customer_name' => ['sometimes', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'address_line' => ['sometimes', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'string', 'max:20'],
            'city' => ['sometimes', 'string', 'max:255'],
            'country_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(config('countries', [])))],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geocode_status' => ['nullable', 'in:not_geocoded,geocoded,pinned,manual,failed'],
            'instructions' => ['nullable', 'string'],
            'service_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'visibility_mode' => ['nullable', 'in:private,queue,eta,live'],
            'window_start_at' => ['nullable', 'date'],
            'window_end_at' => ['nullable', 'date'],
        ];
    }
}
