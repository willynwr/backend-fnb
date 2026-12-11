<?php

namespace App\Access;

use App\Http\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Pemeriksaan PIN dengan pembatasan percobaan (berlaku untuk PIN profil dan PIN Settings). */
class PinService
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_MINUTES = 15;

    /**
     * Cocokkan PIN pada model yang punya kolom pin_hash, failed_attempts, locked_until.
     *
     * @throws ApiException 429 bila terkunci, 401 bila salah
     */
    public function verify(Model $holder, string $pin): void
    {
        // Hitung dan simpan di dalam transaksi; error dilempar sesudahnya
        // supaya penambahan jumlah salah tidak ikut di-rollback.
        $result = DB::transaction(function () use ($holder, $pin): array {
            $row = $holder->newQuery()->lockForUpdate()->findOrFail($holder->getKey());

            if ($row->locked_until !== null && $row->locked_until->isFuture()) {
                return ['locked', (int) ceil(now()->diffInSeconds($row->locked_until, true))];
            }

            if ($row->pin_hash !== null && Hash::check($pin, $row->pin_hash)) {
                $row->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();

                return ['ok', 0];
            }

            $failed = $row->failed_attempts + 1;
            if ($failed >= self::MAX_ATTEMPTS) {
                $row->forceFill(['failed_attempts' => 0, 'locked_until' => now()->addMinutes(self::LOCK_MINUTES)])->save();

                return ['locked', self::LOCK_MINUTES * 60];
            }
            $row->forceFill(['failed_attempts' => $failed])->save();

            return ['wrong', self::MAX_ATTEMPTS - $failed];
        });

        [$status, $value] = $result;
        if ($status === 'locked') {
            throw new ApiException(429, 'PIN_LOCKED', 'PIN terkunci karena terlalu banyak salah. Coba lagi nanti.',
                ['retry_after_seconds' => $value], ['Retry-After' => (string) $value]);
        }
        if ($status === 'wrong') {
            throw new ApiException(401, 'INVALID_PIN', 'PIN salah.', ['attempts_left' => $value]);
        }
    }

    public function hash(string $pin): string
    {
        return Hash::make($pin);
    }

    /**
     * Data agar HP bisa memeriksa PIN tanpa internet (PBKDF2-HMAC-SHA256).
     * Hanya dikirim ke perangkat terdaftar.
     *
     * @return array{salt: string, hash: string, iterations: int}
     */
    public function offlineVerifier(string $pin): array
    {
        $salt = bin2hex(random_bytes(16));
        $iterations = (int) config('access.offline_pin_iterations');

        return [
            'salt' => $salt,
            'hash' => hash_pbkdf2('sha256', $pin, $salt, $iterations, 64),
            'iterations' => $iterations,
        ];
    }
}
