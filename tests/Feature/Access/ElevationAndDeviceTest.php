<?php

namespace Tests\Feature\Access;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AccessHelpers;
use Tests\TestCase;

class ElevationAndDeviceTest extends TestCase
{
    use AccessHelpers, RefreshDatabase;

    public function test_settings_pin_is_created_once_then_needs_elevation_to_change(): void
    {
        [$owner] = $this->loginOwner();

        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '12'])->assertUnprocessable();
        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '123456'])->assertCreated();
        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '654321'])
            ->assertForbidden()->assertJsonPath('error.code', 'ELEVATION_REQUIRED');
    }

    public function test_elevate_needs_settings_pin_to_exist(): void
    {
        [$owner] = $this->loginOwner();
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '123456'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SETTINGS_PIN_NOT_SET');
    }

    public function test_elevate_rejects_wrong_pin_stale_token_and_other_google_account(): void
    {
        [$owner] = $this->loginOwner();
        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '123456'])->assertCreated();

        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '000000'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_PIN')->assertJsonPath('error.attempts_left', 4);

        $this->fakeGoogle(issuedSecondsAgo: 600);
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '123456'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_GOOGLE_TOKEN');

        $this->fakeGoogle();
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:someone-else', 'settings_pin' => '123456'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_GOOGLE_TOKEN');
    }

    public function test_settings_pin_locks_after_five_wrong_attempts(): void
    {
        [$owner] = $this->loginOwner();
        $this->withToken($owner)->postJson('/api/v1/settings-pin', ['pin' => '123456'])->assertCreated();

        foreach (range(1, 4) as $i) {
            $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '000000'])
                ->assertUnauthorized();
        }
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '000000'])
            ->assertStatus(429)->assertJsonPath('error.code', 'PIN_LOCKED')->assertHeader('Retry-After');

        // PIN yang benar pun ditolak selama terkunci.
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '123456'])
            ->assertStatus(429);

        $this->travel(16)->minutes();
        $this->withToken($owner)->postJson('/api/v1/auth/elevate', ['id_token' => 'valid:owner-1', 'settings_pin' => '123456'])
            ->assertOk();
    }

    public function test_elevated_token_expires_after_ten_minutes(): void
    {
        [, , $elevated] = $this->elevatedOwner();
        $this->withToken($elevated)->postJson('/api/v1/devices', ['device_name' => 'A', 'device_fingerprint' => 'x'])->assertCreated();

        $this->travel(11)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($elevated)->postJson('/api/v1/devices', ['device_name' => 'B', 'device_fingerprint' => 'y'])->assertUnauthorized();
    }

    public function test_registering_a_device_needs_elevation(): void
    {
        [$owner] = $this->loginOwner();
        $this->withToken($owner)->postJson('/api/v1/devices', ['device_name' => 'A', 'device_fingerprint' => 'x'])
            ->assertForbidden()->assertJsonPath('error.code', 'ELEVATION_REQUIRED');
    }

    public function test_devices_get_sequential_codes_and_same_fingerprint_is_re_paired(): void
    {
        [$owner, , $elevated] = $this->elevatedOwner();

        $first = $this->registerDevice($elevated, 'fp-1', 'Kasir depan');
        $second = $this->registerDevice($elevated, 'fp-2', 'Kasir belakang');
        $this->assertSame('HP01', $first['device_code']);
        $this->assertSame('HP02', $second['device_code']);

        $again = $this->registerDevice($elevated, 'fp-1', 'Kasir depan baru');
        $this->assertSame($first['device_id'], $again['device_id']);
        $this->assertNotSame($first['token'], $again['token']);

        $this->withToken($owner)->getJson('/api/v1/devices')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_revoked_device_is_locked_out_immediately(): void
    {
        [, , $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);

        $this->withToken($device['token'])->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('kind', 'device');

        $this->withToken($elevated)->deleteJson("/api/v1/devices/{$device['device_id']}")->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($device['token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_revoking_a_device_also_ends_employee_sessions_on_it(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $employee = $this->createEmployee($elevated, $business, 'C1', 'Cashier');
        $session = $this->employeeLogin($device['token'], $employee['id']);

        $this->withToken($elevated)->deleteJson("/api/v1/devices/{$device['device_id']}")->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($session)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_one_business_cannot_touch_another_businesses_device(): void
    {
        [, , $elevatedA] = $this->elevatedOwner('owner-a');
        [, , $elevatedB] = $this->elevatedOwner('owner-b');
        $deviceA = $this->registerDevice($elevatedA);

        $this->withToken($elevatedB)->deleteJson("/api/v1/devices/{$deviceA['device_id']}")->assertNotFound();
    }

    public function test_sensitive_actions_are_written_to_the_audit_log(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $this->withToken($elevated)->deleteJson("/api/v1/devices/{$device['device_id']}")->assertOk();

        $actions = AuditLog::query()->where('business_id', $business->id)->pluck('action')->all();
        $this->assertEqualsCanonicalizing(
            ['settings_pin.create', 'auth.elevate', 'device.register', 'device.revoke'],
            $actions,
        );
    }
}
