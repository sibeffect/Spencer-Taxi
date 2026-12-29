<?php

namespace Sibeffect\SpencerTaxi\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookingStatus: string implements HasColor, HasLabel
{
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed = 'confirmed';

    public function getLabel(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'En attente de paiement',
            self::Confirmed => 'Confirmée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'warning',
            self::Confirmed => 'success',
        };
    }
}
