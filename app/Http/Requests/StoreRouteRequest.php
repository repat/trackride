<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRouteRequest extends FormRequest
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
            'driver_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'service_date' => ['required', 'date'],
            'status' => ['nullable', 'in:draft,scheduled,active,completed,cancelled'],
            'scheduled_start_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
