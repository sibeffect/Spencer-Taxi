<?php

namespace Sibeffect\SpencerTaxi\Tests;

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
