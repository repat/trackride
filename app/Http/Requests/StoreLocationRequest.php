<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLocationRequest extends FormRequest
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
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0'],
            'heading_degrees' => ['nullable', 'integer', 'min:0', 'max:360'],
            'recorded_at' => ['required', 'date'],
            'client_event_id' => ['nullable', 'string', 'max:36'],
            'route_id' => ['nullable', 'integer'],
        ];
    }
}
