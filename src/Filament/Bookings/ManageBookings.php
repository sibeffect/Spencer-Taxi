<?php

namespace Sibeffect\SpencerTaxi\Filament\Bookings;

use Filament\Resources\Pages\ManageRecords;

class ManageBookings extends ManageRecords
{
    protected static string $resource = BookingResource::class;

    protected static ?string $title = 'Courses';
}
