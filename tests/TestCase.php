<?php

namespace Sibeffect\SpencerTaxi\Tests;

use Composer\InstalledVersions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as Orchestra;
use Sibeffect\SpencerTaxi\SpencerTaxiServiceProvider;
use Sibeffect\SpencerTaxi\Tests\Fixtures\User;

#[WithMigration]
class TestCase extends Orchestra
{
    use RefreshDatabase;

    /** Loads Spencer Admin, Filament and Livewire the way an application does. */
    protected $enablesPackageDiscoveries = true;

    protected function getPackageProviders($app): array
    {
        return [
            SpencerTaxiServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        // Spencer Core publishes this migration instead of loading it.
        foreach (['create_company_settings_table', 'add_legal_name_and_address_complement_to_company_settings_table'] as $name) {
            $path = InstalledVersions::getInstallPath('sibeffect/spencer-core')."/database/migrations/{$name}.php";
            $migration = include file_exists($path) ? $path : "{$path}.stub";
            $migration->up();
        }
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'auth.providers.users.model' => User::class,
            'spencer-admin.user_model' => User::class,
            'database.default' => 'testing',
        ]);
    }
}
