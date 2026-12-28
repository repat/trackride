<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PairDeviceRequest;
use App\Services\PairingService;
use Illuminate\Http\JsonResponse;

class DevicePairingController extends Controller
{
    public function __construct(private readonly PairingService $pairing) {}

    public function store(PairDeviceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->pairing->exchange($data['token'], $data['device_label'] ?? null, $request->ip());

        return response()->json([
            'device_token' => $result['raw'],
            'driver' => [
                'id' => $result['device']->driver_id,
                'name' => $result['device']->driver?->name,
            ],
            'server_time' => now()->toIso8601String(),
        ], 201);
    }
}
