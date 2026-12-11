<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Access\AuditLogger;
use App\Access\ConfigVersioner;
use App\Access\PinService;
use App\Http\ApiException;
use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeProfileController extends Controller
{
    public function __construct(
        private readonly PinService $pins,
        private readonly AuditLogger $audit,
        private readonly ConfigVersioner $versions,
    ) {}

    /** Daftar profil aktif. Perangkat juga menerima verifier PIN offline. */
    public function index(Request $request): JsonResponse
    {
        $actor = Actor::of($request);
        $profiles = EmployeeProfile::query()
            ->where('business_id', $actor->business->id)
            ->when($actor->kind === Actor::DEVICE, fn ($q) => $q->where('is_active', true))
            ->with('role')
            ->orderBy('display_name')
            ->get();

        return response()->json([
            'config_version' => $actor->business->config_version,
            'data' => $profiles->map(fn (EmployeeProfile $p) => $this->payload($p, withVerifier: $actor->kind === Actor::DEVICE)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = Actor::of($request);
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'employee_code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('employee_profiles')->where('business_id', $actor->business->id),
            ],
            'role_id' => ['required', 'uuid'],
            'pin' => ['nullable', 'string', 'digits_between:4,8'],
        ]);
        $role = $this->roleOf($actor, $data['role_id']);

        $profile = EmployeeProfile::query()->create([
            'business_id' => $actor->business->id,
            'display_name' => $data['display_name'],
            'employee_code' => strtoupper($data['employee_code']),
            'role_id' => $role->id,
        ] + $this->pinColumns($data['pin'] ?? null));

        $this->audit->record($actor, 'employee.create', 'employee_profile', $profile->id,
            after: ['display_name' => $profile->display_name, 'role' => $role->name]);
        $this->versions->bump($actor->business, $actor->profileId(), "Profil {$profile->display_name} dibuat");

        return response()->json($this->payload($profile->load('role')), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $actor = Actor::of($request);
        $profile = $this->profileOf($actor, $id);
        $data = $request->validate([
            'display_name' => ['sometimes', 'string', 'max:100'],
            'role_id' => ['sometimes', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($profile->employee_code === EmployeeProfile::OWNER_CODE
            && (isset($data['role_id']) || ($data['is_active'] ?? true) === false)) {
            throw new ApiException(422, 'OWNER_PROFILE_LOCKED', 'Role dan status profil Owner tidak bisa diubah.');
        }
        if (isset($data['role_id'])) {
            $data['role_id'] = $this->roleOf($actor, $data['role_id'])->id;
        }

        $before = $profile->only(['display_name', 'role_id', 'is_active']);
        $profile->update($data);

        // Profil yang dinonaktifkan langsung kehilangan sesinya.
        if (($data['is_active'] ?? true) === false) {
            $profile->tokens()->delete();
        }

        $this->audit->record($actor, 'employee.update', 'employee_profile', $profile->id,
            before: $before, after: $profile->only(['display_name', 'role_id', 'is_active']));
        $this->versions->bump($actor->business, $actor->profileId(), "Profil {$profile->display_name} diubah");

        return response()->json($this->payload($profile->load('role')));
    }

    public function setPin(Request $request, string $id): JsonResponse
    {
        $actor = Actor::of($request);
        $profile = $this->profileOf($actor, $id);
        $data = $request->validate(['pin' => ['required', 'string', 'digits_between:4,8']]);

        $profile->update($this->pinColumns($data['pin']));
        $profile->tokens()->delete();

        $this->audit->record($actor, 'employee.set_pin', 'employee_profile', $profile->id);
        $this->versions->bump($actor->business, $actor->profileId(), "PIN {$profile->display_name} diganti");

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function pinColumns(?string $pin): array
    {
        if ($pin === null) {
            return [];
        }
        $offline = $this->pins->offlineVerifier($pin);

        return [
            'pin_hash' => $this->pins->hash($pin),
            'offline_salt' => $offline['salt'],
            'offline_hash' => $offline['hash'],
            'offline_iterations' => $offline['iterations'],
            'failed_attempts' => 0,
            'locked_until' => null,
        ];
    }

    private function profileOf(Actor $actor, string $id): EmployeeProfile
    {
        return EmployeeProfile::query()->where('business_id', $actor->business->id)->findOrFail($id);
    }

    private function roleOf(Actor $actor, string $id): Role
    {
        return Role::query()->where('business_id', $actor->business->id)->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function payload(EmployeeProfile $p, bool $withVerifier = false): array
    {
        $payload = [
            'id' => $p->id,
            'display_name' => $p->display_name,
            'employee_code' => $p->employee_code,
            'role' => ['id' => $p->role->id, 'name' => $p->role->name],
            'permissions' => $p->role->permissionKeys(),
            'is_active' => $p->is_active,
            'has_pin' => $p->pin_hash !== null,
        ];
        if ($withVerifier && $p->pin_hash !== null) {
            $payload['pin_verifier'] = [
                'algorithm' => 'pbkdf2-sha256',
                'salt' => $p->offline_salt,
                'hash' => $p->offline_hash,
                'iterations' => $p->offline_iterations,
            ];
        }

        return $payload;
    }
}
