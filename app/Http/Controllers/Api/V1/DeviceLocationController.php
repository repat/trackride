<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Services\LocationIngestService;
use Illuminate\Http\JsonResponse;

class DeviceLocationController extends Controller
{
    public function __construct(private readonly LocationIngestService $locations) {}

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $device = $request->attributes->get('device');
        $this->locations->ingest($device, $request->validated());

        return response()->json([
            'accepted' => true,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
