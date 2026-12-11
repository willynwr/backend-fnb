<?php

namespace App\Access;

use App\Http\ApiException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifikasi lewat endpoint tokeninfo Google (Google yang memeriksa tanda tangan),
 * lalu kita periksa aud, iss, dan masa berlaku sendiri.
 * TODO sebelum rilis: ganti ke verifikasi JWT lokal dengan kunci publik Google (JWKS).
 */
class TokeninfoGoogleVerifier implements GoogleTokenVerifier
{
    public function verify(string $idToken): array
    {
        $expectedAudience = (string) config('services.google.web_client_id');
        if ($expectedAudience === '') {
            throw new ApiException(503, 'GOOGLE_NOT_CONFIGURED', 'Login Google belum dikonfigurasi di server.');
        }

        try {
            $response = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        } catch (Throwable) {
            throw new ApiException(503, 'GOOGLE_UNREACHABLE', 'Server tidak bisa menghubungi Google.');
        }

        $claims = $response->json();
        if (! $response->ok() || ! is_array($claims)) {
            throw $this->invalid();
        }

        $issuerOk = in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true);
        $audienceOk = ($claims['aud'] ?? null) === $expectedAudience;
        $notExpired = (int) ($claims['exp'] ?? 0) > time();
        if (! $issuerOk || ! $audienceOk || ! $notExpired || empty($claims['sub'])) {
            throw $this->invalid();
        }

        return $claims;
    }

    private function invalid(): ApiException
    {
        return new ApiException(401, 'INVALID_GOOGLE_TOKEN', 'Token Google tidak sah.');
    }
}
