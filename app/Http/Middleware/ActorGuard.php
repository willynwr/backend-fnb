<?php

namespace App\Http\Middleware;

use App\Access\Actor;
use App\Http\ApiException;
use Closure;
use Illuminate\Http\Request;

/**
 * Pakai: `actor:owner`, `actor:device`, `actor:owner,employee`, `actor:owner,elevated`.
 * Jenis (owner/device/employee) boleh salah satu; `elevated` menuntut token elevated.
 * Perangkat yang sudah dicabut selalu ditolak dengan DEVICE_REVOKED.
 */
class ActorGuard
{
    public function handle(Request $request, Closure $next, string ...$rules)
    {
        $actor = Actor::of($request);

        if ($actor->device !== null && ! $actor->device->isActive()) {
            throw new ApiException(401, 'DEVICE_REVOKED', 'Perangkat ini sudah dicabut aksesnya.');
        }

        $kinds = array_values(array_diff($rules, ['elevated']));
        if ($kinds !== [] && ! in_array($actor->kind, $kinds, true)) {
            abort(403);
        }

        if (in_array('elevated', $rules, true) && ! $actor->elevated) {
            throw new ApiException(403, 'ELEVATION_REQUIRED', 'Tindakan ini butuh verifikasi ulang Owner.');
        }

        if ($actor->device !== null) {
            $actor->device->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
