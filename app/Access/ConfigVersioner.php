<?php

namespace App\Access;

use App\Models\Business;
use App\Models\ConfigVersion;
use Illuminate\Support\Facades\DB;

/** Menaikkan versi konfigurasi; HP kasir menarik ulang data bila versinya tertinggal. */
class ConfigVersioner
{
    public function bump(Business $business, string $changedByProfileId, string $summary): int
    {
        return DB::transaction(function () use ($business, $changedByProfileId, $summary) {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $version = $locked->config_version + 1;
            $locked->update(['config_version' => $version]);
            $business->config_version = $version;

            ConfigVersion::query()->create([
                'business_id' => $business->id,
                'version' => $version,
                'effective_at' => now(),
                'changed_by' => $changedByProfileId,
                'summary' => $summary,
            ]);

            return $version;
        });
    }
}
