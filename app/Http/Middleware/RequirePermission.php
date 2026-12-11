<?php

namespace App\Http\Middleware;

use App\Access\Actor;
use Closure;
use Illuminate\Http\Request;

/** Pakai: `permission:report.view`. Diperiksa di server, bukan hanya menyembunyikan tombol. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        if (! Actor::of($request)->can($permission)) {
            abort(403);
        }

        return $next($request);
    }
}
