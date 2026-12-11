<?php

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Format error API: {"error": {"code": "...", "message": "..."}} */
class ApiError
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($e instanceof ApiException) {
            return response()->json(
                ['error' => ['code' => $e->errorCode, 'message' => $e->getMessage()] + $e->extra],
                $e->status,
                $e->headers,
            );
        }

        [$status, $code, $message] = match (true) {
            $e instanceof ValidationException => [422, 'VALIDATION_FAILED', $e->getMessage()],
            $e instanceof AuthenticationException => [401, 'UNAUTHENTICATED', 'Belum login.'],
            $e instanceof HttpExceptionInterface => match ($e->getStatusCode()) {
                403 => [403, 'FORBIDDEN', 'Tidak punya izin.'],
                404 => [404, 'NOT_FOUND', 'Data tidak ditemukan.'],
                429 => [429, 'TOO_MANY_REQUESTS', 'Terlalu banyak percobaan.'],
                default => [$e->getStatusCode(), 'HTTP_ERROR', 'Permintaan ditolak.'],
            },
            default => [500, 'SERVER_ERROR', 'Terjadi kesalahan di server.'],
        };

        $error = ['code' => $code, 'message' => $message];
        if ($e instanceof ValidationException) {
            $error['fields'] = $e->errors();
        }

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json(['error' => $error], $status, $headers);
    }
}
