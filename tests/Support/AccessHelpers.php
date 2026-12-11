<?php

namespace Tests\Support;

use App\Access\GoogleTokenVerifier;
use App\Http\ApiException;
use App\Models\Business;
use App\Models\EmployeeProfile;
use App\Models\Role;

trait AccessHelpers
{
    /** Ganti verifikator Google: token "valid:<sub>" sah, lainnya ditolak. */
    protected function fakeGoogle(int $issuedSecondsAgo = 0): void
    {
        $this->app->instance(GoogleTokenVerifier::class, new class($issuedSecondsAgo) implements GoogleTokenVerifier
        {
            public function __construct(private int $age) {}

            public function verify(string $idToken): array
            {
                if (! str_starts_with($idToken, 'valid:')) {
                    throw new ApiException(401, 'INVALID_GOOGLE_TOKEN', 'Token Google tidak sah.');
                }

                return ['sub' => substr($idToken, 6), 'iat' => time() - $this->age, 'exp' => time() + 3600];
            }
        });
    }

    /** @return array{0: string, 1: Business} token Owner dan usahanya */
    protected function loginOwner(string $sub = 'owner-1'): array
    {
        $this->fakeGoogle();
        $token = $this->postJson('/api/v1/auth/google', ['id_token' => "valid:$sub", 'business_name' => "Usaha $sub"])
            ->assertSuccessful()->json('token');

        return [$token, Business::query()->where('owner_google_sub', $sub)->firstOrFail()];
    }

    /** Owner dengan PIN Settings sudah dibuat dan token elevated. @return array{0: string, 1: Business, 2: string} */
    protected function elevatedOwner(string $sub = 'owner-1'): array
    {
        [$owner, $business] = $this->loginOwner($sub);
        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '123456'])->assertCreated();
        $elevated = $this->withToken($owner)
            ->postJson('/api/v1/auth/elevate', ['id_token' => "valid:$sub", 'settings_pin' => '123456'])
            ->assertOk()->json('token');

        return [$owner, $business, $elevated];
    }

    protected function registerDevice(string $elevated, string $fingerprint = 'fp-1', string $name = 'Kasir depan'): array
    {
        return $this->withToken($elevated)->postJson('/api/v1/devices', [
            'device_name' => $name, 'device_fingerprint' => $fingerprint,
        ])->assertCreated()->json();
    }

    protected function roleId(Business $business, string $name): string
    {
        return Role::query()->where('business_id', $business->id)->where('name', $name)->firstOrFail()->id;
    }

    protected function createEmployee(string $elevated, Business $business, string $code, string $role, ?string $pin = '1234'): array
    {
        return $this->withToken($elevated)->postJson('/api/v1/employee-profiles', [
            'display_name' => "Karyawan $code", 'employee_code' => $code,
            'role_id' => $this->roleId($business, $role), 'pin' => $pin,
        ])->assertCreated()->json();
    }

    /** Karyawan masuk lewat HP kasir; mengembalikan token karyawan. */
    protected function employeeLogin(string $deviceToken, string $profileId, string $pin = '1234'): string
    {
        return $this->withToken($deviceToken)->postJson('/api/v1/auth/pin', [
            'employee_profile_id' => $profileId, 'pin' => $pin,
        ])->assertOk()->json('token');
    }

    protected function ownerProfile(Business $business): EmployeeProfile
    {
        return $business->ownerProfile();
    }
}
