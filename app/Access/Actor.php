<?php

namespace App\Access;

use App\Http\ApiException;
use App\Models\AuthorizedDevice;
use App\Models\Business;
use App\Models\EmployeeProfile;
use Illuminate\Http\Request;

/**
 * Siapa yang memanggil API. `business_id` selalu diambil dari sini (token),
 * tidak pernah dari isi request.
 */
final class Actor
{
    public const OWNER = 'owner';

    public const DEVICE = 'device';

    public const EMPLOYEE = 'employee';

    public const EMPLOYEE_TOKEN_PREFIX = 'employee:';

    public function __construct(
        public readonly string $kind,
        public readonly Business $business,
        public readonly ?EmployeeProfile $employee = null,
        public readonly ?AuthorizedDevice $device = null,
        public readonly bool $elevated = false,
    ) {}

    public static function of(Request $request): self
    {
        $actor = $request->attributes->get('actor');
        if (! $actor instanceof self) {
            $actor = self::fromRequest($request);
            $request->attributes->set('actor', $actor);
        }

        return $actor;
    }

    private static function fromRequest(Request $request): self
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if ($user === null || $token === null) {
            throw new ApiException(401, 'UNAUTHENTICATED', 'Belum login.');
        }

        return match (true) {
            $user instanceof Business => new self(self::OWNER, $user, elevated: $token->can('elevated')),
            $user instanceof AuthorizedDevice => new self(self::DEVICE, $user->business, device: $user),
            $user instanceof EmployeeProfile => self::forEmployee($user, (string) $token->name),
            default => throw new ApiException(401, 'UNAUTHENTICATED', 'Belum login.'),
        };
    }

    private static function forEmployee(EmployeeProfile $employee, string $tokenName): self
    {
        $device = null;
        if (str_starts_with($tokenName, self::EMPLOYEE_TOKEN_PREFIX)) {
            $device = AuthorizedDevice::query()
                ->where('business_id', $employee->business_id)
                ->find(substr($tokenName, strlen(self::EMPLOYEE_TOKEN_PREFIX)));
        }

        return new self(self::EMPLOYEE, $employee->business()->firstOrFail(), $employee, $device);
    }

    /** Owner punya semua izin; karyawan menurut role-nya; perangkat saja tidak punya izin. */
    public function can(string $permission): bool
    {
        return match ($this->kind) {
            self::OWNER => true,
            self::EMPLOYEE => in_array($permission, $this->employee->role->permissionKeys(), true),
            default => false,
        };
    }

    /** Siapa yang dicatat sebagai pengubah konfigurasi. */
    public function profileId(): string
    {
        return $this->employee?->id ?? $this->business->ownerProfile()->id;
    }

    public function actorId(): ?string
    {
        return match ($this->kind) {
            self::OWNER => $this->business->id,
            self::EMPLOYEE => $this->employee->id,
            default => $this->device?->id,
        };
    }
}
