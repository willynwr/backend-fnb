<?php

namespace App\Http;

use RuntimeException;

/** Error bisnis yang dibalas sebagai {"error": {"code", "message"}} dengan status tertentu. */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $extra = [],
        public readonly array $headers = [],
    ) {
        parent::__construct($message);
    }
}
