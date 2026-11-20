<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestIsolationTest extends TestCase
{
    public function test_database_and_external_services_are_isolated(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame(['sqlite'], array_keys(config('database.connections')));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);
        $this->assertSame(1, DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        foreach (['cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array'] as $key => $value) {
            $this->assertSame($value, config($key));
        }
        $this->assertStringStartsWith(sys_get_temp_dir(), storage_path());
    }

    public function test_error_pages_render_without_application_tables_or_private_diagnostics(): void
    {
        $this->get('/missing-page')->assertNotFound()->assertSee('Not Found');
        \Illuminate\Support\Facades\Route::get('/test-server-error', fn () => throw new \RuntimeException('private-provider-detail'));
        $this->get('/test-server-error')->assertServerError()->assertSee('Server Error')->assertDontSee('private-provider-detail');
    }
}
