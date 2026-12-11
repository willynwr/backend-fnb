<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class EmployeeProfile extends BaseModel
{
    use HasApiTokens;

    /** Profil bawaan untuk Owner/PIC; dipakai sebagai "pengubah" konfigurasi. */
    public const OWNER_CODE = 'OWNER';

    protected $hidden = ['pin_hash', 'offline_salt', 'offline_hash', 'offline_iterations'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'locked_until' => 'datetime', 'last_login_at' => 'datetime'];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
