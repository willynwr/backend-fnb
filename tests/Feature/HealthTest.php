<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_reports_database_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'database' => true])
            ->assertJsonStructure(['server_time']);
    }

    public function test_tests_run_on_mysql_in_utc(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('fnb_pos_test', DB::connection()->getDatabaseName());
        $this->assertSame('+00:00', DB::scalar('select @@session.time_zone'));
    }

    public function test_unknown_api_route_uses_contract_error_format(): void
    {
        $this->getJson('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }
}
