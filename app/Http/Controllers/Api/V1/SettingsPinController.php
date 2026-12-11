<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Access\AuditLogger;
use App\Access\PinService;
use App\Http\ApiException;
use App\Http\Controllers\Controller;
use App\Models\SettingsCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsPinController extends Controller
{
    public function __construct(private readonly PinService $pins, private readonly AuditLogger $audit) {}

    /** Buat PIN Settings (pertama kali) atau ganti (butuh token elevated). */
    public function store(Request $request): JsonResponse
    {
        $actor = Actor::of($request);
        $data = $request->validate(['pin' => ['required', 'string', 'digits_between:6,8']]);

        $credential = SettingsCredential::query()->where('business_id', $actor->business->id)->first();
        if ($credential !== null && ! $actor->elevated) {
            throw new ApiException(403, 'ELEVATION_REQUIRED', 'Mengganti PIN Settings butuh verifikasi ulang Owner.');
        }

        $attributes = ['pin_hash' => $this->pins->hash($data['pin']), 'failed_attempts' => 0, 'locked_until' => null];
        if ($credential === null) {
            $credential = SettingsCredential::query()->create($attributes + ['business_id' => $actor->business->id]);
        } else {
            $credential->update($attributes);
        }

        $this->audit->record($actor, $credential->wasRecentlyCreated ? 'settings_pin.create' : 'settings_pin.change', 'settings_credential', $credential->id);

        return response()->json(['ok' => true], $credential->wasRecentlyCreated ? 201 : 200);
    }
}
