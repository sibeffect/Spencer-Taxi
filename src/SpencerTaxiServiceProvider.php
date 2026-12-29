<?php

namespace Sibeffect\SpencerTaxi;

use Filament\Panel;
use Sibeffect\SpencerTaxi\Filament\SpencerTaxiPlugin;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SpencerTaxiServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('spencer-taxi')
            ->hasConfigFile()
            ->hasViews()
            ->hasRoute('web');
    }

    public function packageRegistered(): void
    {
        // The panel of Spencer Admin is created later, when it is resolved.
        Panel::configureUsing(fn (Panel $panel): Panel => $panel->plugin(new SpencerTaxiPlugin));
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
