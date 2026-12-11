<?php

namespace App\Models;

class SettingsCredential extends BaseModel
{
    protected $hidden = ['pin_hash'];

    protected function casts(): array
    {
        return ['locked_until' => 'datetime'];
    }
}
