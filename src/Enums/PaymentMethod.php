<?php

namespace Sibeffect\SpencerTaxi\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case OnSite = 'on_site';
    case Online = 'online';

    public function getLabel(): string
    {
        return match ($this) {
            self::OnSite => 'Sur place',
            self::Online => 'En ligne',
        };
    }
}
