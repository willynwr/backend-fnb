<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Access\AuditLogger;
use App\Access\BusinessProvisioner;
use App\Access\GoogleTokenVerifier;
use App\Access\PinService;
use App\Http\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AuthorizedDevice;
use App\Models\Business;
use App\Models\EmployeeProfile;
use App\Models\SettingsCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly BusinessProvisioner $provisioner,
        private readonly PinService $pins,
        private readonly AuditLogger $audit,
    ) {}

    /** Login Owner dengan ID token Google. Usaha dibuat otomatis saat pertama login. */
    public function google(Request $request, GoogleTokenVerifier $google): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'timezone' => ['nullable', 'timezone:all'],
        ]);

        $claims = $google->verify($data['id_token']);

        return $this->ownerSession((string) $claims['sub'], $data['business_name'] ?? null, $data['timezone'] ?? null);
    }

    /** Login Owner tanpa Google untuk lokal/tes. Di luar itu dibalas 404. */
    public function devOwner(Request $request): JsonResponse
    {
        abort_unless(config('access.dev_login') && app()->environment('local', 'testing'), 404);

        $data = $request->validate(['business_name' => ['nullable', 'string', 'max:150']]);

        return $this->ownerSession('dev-owner', $data['business_name'] ?? null, null);
    }

    private function ownerSession(string $sub, ?string $name, ?string $timezone): JsonResponse
    {
        $business = Business::query()->where('owner_google_sub', $sub)->first();
        $isNew = $business === null;
        $business ??= $this->provisioner->create($sub, $name ?: 'Usaha Saya', $timezone ?: 'Asia/Jakarta');

        $token = $business->createToken('owner', ['owner'], now()->addDays(config('access.owner_token_days')));

        return response()->json([
            'token' => $token->plainTextToken,
            'is_new' => $isNew,
            'business' => $this->businessPayload($business),
        ], $isNew ? 201 : 200);
    }

    /**
     * Naik ke token elevated (10 menit) untuk mengubah pengaturan sensitif.
     * Butuh ID token Google yang baru dan PIN Settings.
     */
    public function elevate(Request $request, GoogleTokenVerifier $google): JsonResponse
    {
        $actor = Actor::of($request);
        $business = $actor->business;
        $devBypass = config('access.dev_login') && app()->environment('local', 'testing')
            && $business->owner_google_sub === 'dev-owner';

        $data = $request->validate([
            'id_token' => [$devBypass ? 'nullable' : 'required', 'string'],
            'settings_pin' => ['required', 'string'],
        ]);

        if (! $devBypass) {
            $claims = $google->verify($data['id_token']);
            $fresh = time() - (int) ($claims['iat'] ?? 0) <= config('access.fresh_id_token_seconds');
            if (($claims['sub'] ?? null) !== $business->owner_google_sub || ! $fresh) {
                throw new ApiException(401, 'INVALID_GOOGLE_TOKEN', 'Verifikasi Google tidak sah atau sudah lama.');
            }
        }

        $credential = SettingsCredential::query()->where('business_id', $business->id)->first();
        if ($credential === null) {
            throw new ApiException(409, 'SETTINGS_PIN_NOT_SET', 'PIN Settings belum dibuat.');
        }
        $this->pins->verify($credential, $data['settings_pin']);

        $business->tokens()->where('name', 'elevated')->delete();
        $expiresAt = now()->addMinutes(config('access.elevated_token_minutes'));
        $token = $business->createToken('elevated', ['owner', 'elevated'], $expiresAt);

        $this->audit->record(new Actor(Actor::OWNER, $business), 'auth.elevate', 'business', $business->id);

        return response()->json(['token' => $token->plainTextToken, 'expires_at' => $expiresAt->toIso8601String()]);
    }

    /** Karyawan masuk di HP kasir dengan PIN profilnya (token perangkat). */
    public function pin(Request $request): JsonResponse
    {
        $actor = Actor::of($request);
        $data = $request->validate([
            'employee_profile_id' => ['required', 'uuid'],
            'pin' => ['required', 'string'],
        ]);

        $profile = EmployeeProfile::query()
            ->where('business_id', $actor->business->id)
            ->where('is_active', true)
            ->with('role')
            ->find($data['employee_profile_id']);
        if ($profile === null || $profile->pin_hash === null) {
            throw new ApiException(401, 'INVALID_PIN', 'PIN salah.');
        }

        $this->pins->verify($profile, $data['pin']);
        $profile->forceFill(['last_login_at' => now()])->save();

        // Satu sesi karyawan per perangkat: sesi lama di HP ini dicabut.
        $tokenName = Actor::EMPLOYEE_TOKEN_PREFIX.$actor->device->id;
        $profile->tokens()->where('name', $tokenName)->delete();
        $token = $profile->createToken($tokenName, ['employee'], now()->addHours(config('access.employee_token_hours')));

        $session = new Actor(Actor::EMPLOYEE, $actor->business, $profile, $actor->device);
        $this->audit->record($session, 'auth.pin_login', 'employee_profile', $profile->id);

        return response()->json([
            'token' => $token->plainTextToken,
            'employee' => ['id' => $profile->id, 'display_name' => $profile->display_name, 'role' => $profile->role->name],
            'permissions' => $profile->role->permissionKeys(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $actor = Actor::of($request);

        return response()->json([
            'kind' => $actor->kind,
            'elevated' => $actor->elevated,
            'business' => $this->businessPayload($actor->business),
            'employee' => $actor->employee ? ['id' => $actor->employee->id, 'display_name' => $actor->employee->display_name] : null,
            'device' => $actor->device ? $this->devicePayload($actor->device) : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function businessPayload(Business $business): array
    {
        return [
            'id' => $business->id,
            'name' => $business->name,
            'timezone' => $business->business_timezone,
            'config_version' => $business->config_version,
        ];
    }

    /** @return array<string, mixed> */
    private function devicePayload(AuthorizedDevice $device): array
    {
        return ['id' => $device->id, 'code' => $device->device_code, 'name' => $device->device_name];
    }
}
