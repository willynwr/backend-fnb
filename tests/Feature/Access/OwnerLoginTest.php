<?php

namespace Tests\Feature\Access;

use App\Models\Business;
use App\Models\ConfigVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AccessHelpers;
use Tests\TestCase;

class OwnerLoginTest extends TestCase
{
    use AccessHelpers, RefreshDatabase;

    public function test_first_login_creates_business_with_default_roles_and_owner_profile(): void
    {
        $this->fakeGoogle();

        $response = $this->postJson('/api/v1/auth/google', ['id_token' => 'valid:sub-a', 'business_name' => 'Kopi Senja'])
            ->assertCreated()
            ->assertJsonPath('is_new', true)
            ->assertJsonPath('business.name', 'Kopi Senja')
            ->assertJsonPath('business.timezone', 'Asia/Jakarta')
            ->assertJsonPath('business.config_version', 1);

        $business = Business::query()->findOrFail($response->json('business.id'));
        $this->assertEqualsCanonicalizing(['Owner', 'Manager', 'Cashier', 'Finance'], $business->roles->pluck('name')->all());
        $this->assertSame('OWNER', $business->ownerProfile()->employee_code);
        $this->assertSame(1, ConfigVersion::query()->where('business_id', $business->id)->count());
    }

    public function test_second_login_returns_same_business(): void
    {
        [, $first] = $this->loginOwner('sub-a');
        $this->postJson('/api/v1/auth/google', ['id_token' => 'valid:sub-a'])
            ->assertOk()->assertJsonPath('is_new', false)->assertJsonPath('business.id', $first->id);

        $this->assertSame(1, Business::query()->count());
    }

    public function test_invalid_google_token_is_rejected(): void
    {
        $this->fakeGoogle();
        $this->postJson('/api/v1/auth/google', ['id_token' => 'garbage'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'INVALID_GOOGLE_TOKEN');
    }

    public function test_google_login_without_server_client_id_fails_clearly(): void
    {
        config(['services.google.web_client_id' => '']);
        $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])
            ->assertStatus(503)->assertJsonPath('error.code', 'GOOGLE_NOT_CONFIGURED');
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');

        [$token, $business] = $this->loginOwner();
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('kind', 'owner')->assertJsonPath('business.id', $business->id);
    }

    public function test_dev_login_only_works_when_enabled(): void
    {
        $this->postJson('/api/v1/auth/dev-owner')->assertNotFound();

        config(['access.dev_login' => true]);
        $this->postJson('/api/v1/auth/dev-owner')->assertCreated()->assertJsonStructure(['token']);
    }

    public function test_dev_login_is_refused_outside_local_even_when_enabled(): void
    {
        config(['access.dev_login' => true]);
        $this->app['env'] = 'production';

        $this->postJson('/api/v1/auth/dev-owner')->assertNotFound();
    }

    public function test_logout_revokes_the_token(): void
    {
        [$token] = $this->loginOwner();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
