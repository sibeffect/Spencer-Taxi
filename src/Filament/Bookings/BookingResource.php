<?php

namespace Sibeffect\SpencerTaxi\Filament\Bookings;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Models\Booking;
use UnitEnum;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $slug = 'taxi-bookings';

    protected static ?string $modelLabel = 'course';

    protected static ?string $pluralModelLabel = 'courses';

    protected static ?string $navigationLabel = 'Courses';

    protected static string|UnitEnum|null $navigationGroup = 'Gestion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = -1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('reference')->label('Référence')->state(fn (Booking $record): string => $record->reference()),
            TextEntry::make('status')->label('Statut')->badge(),
            TextEntry::make('departure')->label('Départ prévu')->state(fn (Booking $record): string => $record->formattedDeparture()),
            TextEntry::make('price')->label('Prix estimé')->state(fn (Booking $record): string => $record->formattedPrice()),
            TextEntry::make('start_label')->label('Départ'),
            TextEntry::make('end_label')->label('Destination'),
            TextEntry::make('client')->label('Client')->state(fn (Booking $record): string => $record->fullName()),
            TextEntry::make('phone')->label('Téléphone')
                ->url(fn (Booking $record): string => 'tel:'.preg_replace('/[^+\d]/', '', $record->phone)),
            TextEntry::make('email')->label('E-mail')->url(fn (Booking $record): string => "mailto:{$record->email}"),
            TextEntry::make('payment_method')->label('Paiement')
                ->formatStateUsing(fn (Booking $record): string => $record->payment_method->getLabel().($record->paid_at ? ', payé' : '')),
            TextEntry::make('distance')->label('Distance')
                ->formatStateUsing(fn (Booking $record): string => number_format($record->distance / 1000, 1, ',', ' ').' km'
                    .($record->is_route_verified ? '' : ' (non vérifiée auprès de Google)')),
            TextEntry::make('confirmation')->label('E-mail de confirmation')
                ->state(fn (Booking $record): string => $record->confirmation_sent_at ? 'Envoyé' : 'Non envoyé'),
            TextEntry::make('notes')->label('Remarque du client')->placeholder('Aucune')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('departure_at')->label('Départ prévu')->sortable()
                    ->formatStateUsing(fn (Booking $record): string => $record->formattedDeparture()),
                TextColumn::make('last_name')->label('Client')->searchable(['first_name', 'last_name', 'email', 'phone'])
                    ->formatStateUsing(fn (Booking $record): string => $record->fullName())
                    ->description(fn (Booking $record): string => $record->phone),
                TextColumn::make('start_label')->label('Trajet')->wrap()
                    ->description(fn (Booking $record): string => "→ {$record->end_label}"),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (Booking $record): string => $record->formattedPrice()),
                TextColumn::make('payment_method')->label('Paiement'),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->defaultSort('departure_at')
            ->filters([
                Filter::make('upcoming')->label('À venir')->default()
                    ->query(fn (Builder $query): Builder => $query->where('departure_at', '>=', now()->subHours(3))),
                SelectFilter::make('status')->label('Statut')->options(BookingStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('maps')->label('Itinéraire')->icon(Heroicon::OutlinedMap)
                    ->url(fn (Booking $record): string => $record->mapsUrl(), shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading('Aucune course');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBookings::route('/'),
        ];
    }
}
