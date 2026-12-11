<?php

namespace App\Access;

use App\Http\ApiException;

interface GoogleTokenVerifier
{
    /**
     * Periksa ID token Google dan kembalikan klaimnya (sub, aud, iss, iat, exp, email).
     *
     * @return array<string, mixed>
     *
     * @throws ApiException jika token tidak sah
     */
    public function verify(string $idToken): array;
}
