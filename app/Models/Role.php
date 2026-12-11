<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Role extends BaseModel
{
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        return $this->permissions()->orderBy('permission_key')->pluck('permission_key')->all();
    }

    /** @param  list<string>  $keys */
    public function syncPermissionKeys(array $keys): void
    {
        $ids = Permission::query()->whereIn('permission_key', $keys)->pluck('id');
        $now = now()->format('Y-m-d H:i:s.v');

        DB::transaction(function () use ($ids, $now) {
            DB::table('role_permissions')->where('role_id', $this->id)->delete();
            DB::table('role_permissions')->insert($ids->map(fn ($id) => [
                'business_id' => $this->business_id,
                'role_id' => $this->id,
                'permission_id' => $id,
                'created_at' => $now,
            ])->all());
        });
    }
}
