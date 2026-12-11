<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class Business extends BaseModel
{
    use HasApiTokens;

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function employeeProfiles(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(AuthorizedDevice::class);
    }

    public function ownerProfile(): EmployeeProfile
    {
        return $this->employeeProfiles()->where('employee_code', EmployeeProfile::OWNER_CODE)->firstOrFail();
    }
}
