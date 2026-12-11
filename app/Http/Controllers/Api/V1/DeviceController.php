<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Access\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AuthorizedDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $devices = AuthorizedDevice::query()
            ->where('business_id', Actor::of($request)->business->id)
            ->orderBy('device_code')
            ->get()
            ->map(fn (AuthorizedDevice $d) => $this->payload($d));

        return response()->json(['data' => $devices]);
    }

    /** Daftarkan HP kasir. Fingerprint yang sama dipasangkan ulang ke perangkat yang sama. */
    public function store(Request $request): JsonResponse
    {
        $actor = Actor::of($request);
        $data = $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
            'device_fingerprint' => ['required', 'string', 'max:190'],
        ]);

        [$device, $plain] = DB::transaction(function () use ($actor, $data) {
            $device = AuthorizedDevice::query()
                ->where('business_id', $actor->business->id)
                ->where('device_fingerprint', $data['device_fingerprint'])
                ->lockForUpdate()
                ->first();

            if ($device === null) {
                // Kunci baris usaha supaya dua pendaftaran bersamaan tidak memakai kode yang sama.
                $actor->business->newQuery()->lockForUpdate()->find($actor->business->id);
                $next = AuthorizedDevice::query()->where('business_id', $actor->business->id)->count() + 1;
                $device = AuthorizedDevice::query()->create($data + [
                    'business_id' => $actor->business->id,
                    'device_code' => sprintf('HP%02d', $next),
                ]);
            } else {
                $device->update([
                    'device_name' => $data['device_name'],
                    'is_authorized' => true,
                    'revoked_at' => null,
                ]);
                $device->tokens()->delete();
            }

            return [$device, $device->createToken('device', ['device'])->plainTextToken];
        });

        $this->audit->record($actor, 'device.register', 'authorized_device', $device->id, after: ['code' => $device->device_code, 'name' => $device->device_name]);

        return response()->json([
            'device_id' => $device->id,
            'device_code' => $device->device_code,
            'token' => $plain,
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $actor = Actor::of($request);
        $device = AuthorizedDevice::query()->where('business_id', $actor->business->id)->findOrFail($id);

        DB::transaction(function () use ($device) {
            $device->update(['is_authorized' => false, 'revoked_at' => now()]);
            $device->tokens()->delete();
            // Sesi karyawan yang sedang aktif di HP itu ikut dicabut.
            DB::table('personal_access_tokens')->where('name', Actor::EMPLOYEE_TOKEN_PREFIX.$device->id)->delete();
        });

        $this->audit->record($actor, 'device.revoke', 'authorized_device', $device->id);

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(AuthorizedDevice $d): array
    {
        return [
            'id' => $d->id,
            'code' => $d->device_code,
            'name' => $d->device_name,
            'is_active' => $d->isActive(),
            'revoked_at' => $d->revoked_at?->toIso8601String(),
            'last_seen_at' => $d->last_seen_at?->toIso8601String(),
            'last_sync_at' => $d->last_sync_at?->toIso8601String(),
        ];
    }
}
