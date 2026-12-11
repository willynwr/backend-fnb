<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Dasar semua model: kunci UUID, waktu UTC dengan milidetik. */
abstract class BaseModel extends Model
{
    use Authenticatable, HasUuids;

    protected $guarded = [];

    protected $dateFormat = 'Y-m-d H:i:s.v';
}
