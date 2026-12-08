<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
            $database = true;
        } catch (Throwable $e) {
            report($e);
            $database = false;
        }

        return response()->json([
            'status' => $database ? 'ok' : 'degraded',
            'database' => $database,
            'server_time' => now()->utc()->toIso8601ZuluString(),
        ], $database ? 200 : 503);
    }
}
