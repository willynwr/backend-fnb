<?php

namespace Tests\Feature\Access;

use App\Models\Business;
use App\Models\EmployeeProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AccessHelpers;
use Tests\TestCase;

class EmployeeAndPermissionTest extends TestCase
{
    use AccessHelpers, RefreshDatabase;

    public function test_employee_writes_need_elevation_and_bump_config_version(): void
    {
        [$owner, $business, $elevated] = $this->elevatedOwner();
        $roleId = $this->roleId($business, 'Cashier');
        $payload = ['display_name' => 'Sari', 'employee_code' => 'c1', 'role_id' => $roleId, 'pin' => '1234'];

        $this->withToken($owner)->postJson('/api/v1/employee-profiles', $payload)
            ->assertForbidden()->assertJsonPath('error.code', 'ELEVATION_REQUIRED');

        $before = $business->fresh()->config_version;
        $this->withToken($elevated)->postJson('/api/v1/employee-profiles', $payload)
            ->assertCreated()->assertJsonPath('employee_code', 'C1')->assertJsonPath('has_pin', true);
        $this->assertSame($before + 1, $business->fresh()->config_version);

        $this->withToken($elevated)->postJson('/api/v1/employee-profiles', $payload)->assertUnprocessable();
    }

    public function test_pin_is_never_returned_to_owner_listing_but_devices_get_an_offline_verifier(): void
    {
        [$owner, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $employee = $this->createEmployee($elevated, $business, 'C1', 'Cashier', '1234');

        $this->assertStringNotContainsString('pin_hash', $this->withToken($owner)->getJson('/api/v1/employee-profiles')->getContent());
        $ownerView = collect($this->withToken($owner)->getJson('/api/v1/employee-profiles')->json('data'))->firstWhere('id', $employee['id']);
        $this->assertArrayNotHasKey('pin_verifier', $ownerView);

        $deviceView = collect($this->withToken($device['token'])->getJson('/api/v1/employee-profiles')->json('data'))->firstWhere('id', $employee['id']);
        $verifier = $deviceView['pin_verifier'];
        $this->assertSame('pbkdf2-sha256', $verifier['algorithm']);
        $this->assertSame($verifier['hash'], hash_pbkdf2('sha256', '1234', $verifier['salt'], $verifier['iterations'], 64));
        $this->assertNotSame($verifier['hash'], hash_pbkdf2('sha256', '9999', $verifier['salt'], $verifier['iterations'], 64));
    }

    public function test_employee_logs_in_with_pin_and_gets_role_permissions(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $employee = $this->createEmployee($elevated, $business, 'C1', 'Cashier');

        $this->withToken($device['token'])->postJson('/api/v1/auth/pin', ['employee_profile_id' => $employee['id'], 'pin' => '1234'])
            ->assertOk()
            ->assertJsonPath('employee.role', 'Cashier')
            ->assertJsonFragment(['permissions' => ['cash.movement', 'pos.cancel_order', 'pos.discount', 'pos.sell', 'shift.manage']]);

        $this->assertNotNull(EmployeeProfile::query()->find($employee['id'])->last_login_at);
    }

    public function test_wrong_pin_locks_the_profile_after_five_attempts(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $employee = $this->createEmployee($elevated, $business, 'C1', 'Cashier');
        $attempt = fn (string $pin) => $this->withToken($device['token'])
            ->postJson('/api/v1/auth/pin', ['employee_profile_id' => $employee['id'], 'pin' => $pin]);

        foreach (range(1, 4) as $i) {
            $attempt('0000')->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_PIN');
        }
        $attempt('0000')->assertStatus(429)->assertJsonPath('error.code', 'PIN_LOCKED');
        $attempt('1234')->assertStatus(429);

        $this->travel(16)->minutes();
        $attempt('1234')->assertOk();
    }

    public function test_inactive_profile_and_profile_without_pin_cannot_log_in(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $inactive = $this->createEmployee($elevated, $business, 'C1', 'Cashier');
        $noPin = $this->createEmployee($elevated, $business, 'C2', 'Cashier', pin: null);
        $this->withToken($elevated)->patchJson("/api/v1/employee-profiles/{$inactive['id']}", ['is_active' => false])->assertOk();

        $this->withToken($device['token'])->postJson('/api/v1/auth/pin', ['employee_profile_id' => $inactive['id'], 'pin' => '1234'])->assertUnauthorized();
        $this->withToken($device['token'])->postJson('/api/v1/auth/pin', ['employee_profile_id' => $noPin['id'], 'pin' => '1234'])->assertUnauthorized();

        $listed = collect($this->withToken($device['token'])->getJson('/api/v1/employee-profiles')->json('data'))->pluck('id');
        $this->assertNotContains($inactive['id'], $listed);
    }

    public function test_employee_cannot_log_in_with_a_profile_from_another_business(): void
    {
        [, $businessA, $elevatedA] = $this->elevatedOwner('owner-a');
        [, , $elevatedB] = $this->elevatedOwner('owner-b');
        $deviceB = $this->registerDevice($elevatedB);
        $employeeA = $this->createEmployee($elevatedA, $businessA, 'C1', 'Cashier');

        $this->withToken($deviceB['token'])->postJson('/api/v1/auth/pin', ['employee_profile_id' => $employeeA['id'], 'pin' => '1234'])
            ->assertUnauthorized();
    }

    public function test_cannot_assign_a_role_from_another_business(): void
    {
        [, , $elevatedA] = $this->elevatedOwner('owner-a');
        [, $businessB] = $this->loginOwner('owner-b');

        $this->withToken($elevatedA)->postJson('/api/v1/employee-profiles', [
            'display_name' => 'X', 'employee_code' => 'X1', 'role_id' => $this->roleId($businessB, 'Cashier'),
        ])->assertNotFound();
    }

    public function test_owner_profile_cannot_be_demoted_or_deactivated(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $profile = $this->ownerProfile($business);

        $this->withToken($elevated)->patchJson("/api/v1/employee-profiles/{$profile->id}", ['is_active' => false])
            ->assertUnprocessable()->assertJsonPath('error.code', 'OWNER_PROFILE_LOCKED');
        $this->withToken($elevated)->patchJson("/api/v1/employee-profiles/{$profile->id}", ['role_id' => $this->roleId($business, 'Cashier')])
            ->assertUnprocessable();
    }

    public function test_changing_a_pin_ends_existing_sessions(): void
    {
        [, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $employee = $this->createEmployee($elevated, $business, 'M1', 'Manager');
        $session = $this->employeeLogin($device['token'], $employee['id']);

        $this->withToken($elevated)->putJson("/api/v1/employee-profiles/{$employee['id']}/pin", ['pin' => '5678'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($session)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->employeeLogin($device['token'], $employee['id'], '5678');
    }

    public function test_audit_log_access_is_decided_by_permission_on_the_server(): void
    {
        [$owner, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $cashier = $this->createEmployee($elevated, $business, 'C1', 'Cashier');
        $manager = $this->createEmployee($elevated, $business, 'M1', 'Manager');

        $this->withToken($owner)->getJson('/api/v1/audit-logs')->assertOk()->assertJsonStructure(['data', 'next_cursor']);
        $this->withToken($device['token'])->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->withToken($this->employeeLogin($device['token'], $cashier['id']))->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->withToken($this->employeeLogin($device['token'], $manager['id']))->getJson('/api/v1/audit-logs')->assertOk();
    }

    public function test_role_permission_change_takes_effect_and_owner_role_is_locked(): void
    {
        [$owner, $business, $elevated] = $this->elevatedOwner();
        $device = $this->registerDevice($elevated);
        $cashier = $this->createEmployee($elevated, $business, 'C1', 'Cashier');
        $session = $this->employeeLogin($device['token'], $cashier['id']);
        $cashierRole = $this->roleId($business, 'Cashier');

        $this->withToken($session)->getJson('/api/v1/audit-logs')->assertForbidden();

        $this->withToken($owner)->putJson("/api/v1/roles/$cashierRole/permissions", ['permissions' => ['audit.view']])
            ->assertForbidden()->assertJsonPath('error.code', 'ELEVATION_REQUIRED');
        $this->withToken($elevated)->putJson("/api/v1/roles/$cashierRole/permissions", ['permissions' => ['audit.view', 'nonsense']])
            ->assertUnprocessable();
        $this->withToken($elevated)->putJson("/api/v1/roles/$cashierRole/permissions", ['permissions' => ['audit.view']])
            ->assertOk()->assertJsonPath('permissions', ['audit.view']);

        $this->withToken($session)->getJson('/api/v1/audit-logs')->assertOk();

        $ownerRole = $this->roleId($business, 'Owner');
        $this->withToken($elevated)->putJson("/api/v1/roles/$ownerRole/permissions", ['permissions' => []])
            ->assertUnprocessable()->assertJsonPath('error.code', 'OWNER_ROLE_LOCKED');
    }

    public function test_audit_logs_do_not_leak_across_businesses(): void
    {
        [$ownerA, , $elevatedA] = $this->elevatedOwner('owner-a');
        [$ownerB] = $this->loginOwner('owner-b');
        $this->registerDevice($elevatedA);

        $this->assertCount(0, $this->withToken($ownerB)->getJson('/api/v1/audit-logs')->json('data'));
        $this->assertGreaterThan(0, count($this->withToken($ownerA)->getJson('/api/v1/audit-logs')->json('data')));
    }

    public function test_every_business_is_a_separate_workspace(): void
    {
        $this->loginOwner('owner-a');
        $this->loginOwner('owner-b');
        $this->assertSame(2, Business::query()->count());
    }
}
