<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->loadEnvironmentFrom('.env.testing');
        $testStorage = sys_get_temp_dir().'/industrial-tests-'.getmypid();
        foreach (['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            if (! is_dir($testStorage.'/'.$directory)) {
                mkdir($testStorage.'/'.$directory, 0700, true);
            }
        }
        $app->useStoragePath($testStorage);
        $app->afterBootstrapping(\Illuminate\Foundation\Bootstrap\LoadConfiguration::class, function ($app) {
            $app['config']->set('database.default', 'sqlite');
            $app['config']->set('database.connections', [
                'sqlite' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                    'prefix' => '',
                    'foreign_key_constraints' => true,
                ],
            ]);
            $app['config']->set('mail.default', 'array');
            $app['config']->set('mail.from.address', 'admin@example.test');
            $app['config']->set('cache.default', 'array');
            $app['config']->set('session.driver', 'array');
            $app['config']->set('queue.default', 'sync');
            $app['config']->set('logging.default', 'null');
            $app['config']->set('filesystems.default', 'local');
            $app['config']->set('view.compiled', $app->storagePath('framework/views'));
        });
        $app->make(Kernel::class)->bootstrap();

        $connection = $app['db']->connection();
        if (! $app->environment('testing') || $connection->getDriverName() !== 'sqlite'
            || $connection->getDatabaseName() !== ':memory:'
            || $connection->selectOne('PRAGMA database_list')->file !== '') {
            throw new \RuntimeException('Tests require a verified in-memory SQLite database.');
        }

        return $app;
    }
}
