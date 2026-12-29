<?php

namespace Sibeffect\SpencerTaxi\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;

class SpencerTaxiPlugin implements Plugin
{
    public function getId(): string
    {
        return 'spencer-taxi';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([ManageTaxiFares::class]);
    }

    public function boot(Panel $panel): void {}
}
