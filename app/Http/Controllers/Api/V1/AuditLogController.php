<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entity_type' => ['nullable', 'string', 'max:60'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $page = AuditLog::query()
            ->where('business_id', Actor::of($request)->business->id)
            ->when($data['entity_type'] ?? null, fn ($q, $type) => $q->where('entity_type', $type))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 50);

        return response()->json([
            'data' => $page->items(),
            'next_cursor' => $page->nextCursor()?->encode(),
        ]);
    }
}
