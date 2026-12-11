<?php

namespace App\Models;

class AuditLog extends BaseModel
{
    protected function casts(): array
    {
        return ['before_json' => 'array', 'after_json' => 'array'];
    }
}
