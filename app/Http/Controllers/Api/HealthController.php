<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SchemaReadinessService;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    public function ready(SchemaReadinessService $readiness): JsonResponse
    {
        $status = $readiness->status();

        if (! $status['ready']) {
            return response()->json([
                'status' => 'not_ready',
                'reason' => $status['reason'],
            ], 503);
        }

        return response()->json([
            'status' => 'ready',
            'version' => config('efios.platform_version'),
        ]);
    }
}
