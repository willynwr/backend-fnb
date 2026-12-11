<?php

namespace App\Access;

use App\Models\Business;
use App\Models\ConfigVersion;
use App\Models\EmployeeProfile;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/** Membuat workspace usaha baru beserta role bawaan dan profil Owner. */
class BusinessProvisioner
{
    public function create(string $ownerGoogleSub, string $name, string $timezone): Business
    {
        return DB::transaction(function () use ($ownerGoogleSub, $name, $timezone) {
            Permissions::sync();

            $business = Business::query()->create([
                'name' => $name,
                'business_timezone' => $timezone,
                'owner_google_sub' => $ownerGoogleSub,
                'config_version' => 1,
            ]);

            $ownerRole = null;
            foreach (Permissions::defaultRoles() as $roleName => $keys) {
                $role = Role::query()->create(['business_id' => $business->id, 'name' => $roleName]);
                $role->syncPermissionKeys($keys);
                if ($roleName === Permissions::OWNER_ROLE) {
                    $ownerRole = $role;
                }
            }

            $ownerProfile = EmployeeProfile::query()->create([
                'business_id' => $business->id,
                'display_name' => 'Owner',
                'employee_code' => EmployeeProfile::OWNER_CODE,
                'role_id' => $ownerRole->id,
            ]);

            ConfigVersion::query()->create([
                'business_id' => $business->id,
                'version' => 1,
                'effective_at' => now(),
                'changed_by' => $ownerProfile->id,
                'summary' => 'Usaha dibuat',
            ]);

            return $business;
        });
    }
}
