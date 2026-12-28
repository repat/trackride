<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'version' => config('trackride.version'),
            'api' => 'v1',
            'edition' => config('trackride.edition'),
        ]);
    }
}
