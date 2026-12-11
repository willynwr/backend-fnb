<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class AuthorizedDevice extends BaseModel
{
    use HasApiTokens;

    protected function casts(): array
    {
        return ['is_authorized' => 'boolean', 'revoked_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function isActive(): bool
    {
        return $this->is_authorized && $this->revoked_at === null;
    }
}
