<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Step1SchemaGuardTest extends TestCase
{
    private ?string $tempDb = null;

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        DB::purge('sqlite');

        if ($this->tempDb !== null && is_file($this->tempDb)) {
            @unlink($this->tempDb);
        }

        parent::tearDown();
    }

    public function test_uninitialized_schema_blocks_traffic_with_503_while_health_remains_reachable(): void
    {
        $this->tempDb = tempnam(sys_get_temp_dir(), 'efios_step1_');
        config(['database.connections.sqlite.database' => $this->tempDb]);
        DB::purge('sqlite');

        $this->getJson('/api/health')->assertStatus(200);

        $this->getJson('/api/ready')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'not_ready',
                'reason' => 'schema_not_initialized',
            ]);

        $blocked = $this->get('/');
        $blocked->assertStatus(503)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        Artisan::call('migrate', ['--force' => true]);

        $this->getJson('/api/ready')->assertStatus(200);
        $this->get('/')->assertStatus(200);
    }

    public function test_unconfigured_database_fails_readiness_without_leaking_credentials(): void
    {
        config(['database.connections.sqlite.database' => '/nonexistent-dir-that-fails/missing.sqlite']);
        DB::purge('sqlite');

        $response = $this->getJson('/api/ready');
        $response->assertStatus(503)
            ->assertExactJson([
                'status' => 'not_ready',
                'reason' => 'database_unavailable',
            ]);
        $this->assertStringNotContainsString('nonexistent-dir', $response->getContent());
    }
}
