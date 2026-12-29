<?php

namespace Sibeffect\SpencerTaxi\Filament;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Sibeffect\SpencerTaxi\Models\TaxiFare;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageTaxiFares extends Page
{
    protected static ?string $slug = 'taxi-fares';

    protected static ?string $title = 'Tarifs taxi';

    protected static string|UnitEnum|null $navigationGroup = 'Gestion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyEuro;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(TaxiFare::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Tarifs de jour')
                    ->description('Le client paie la prise en charge, plus le prix au kilomètre. Les tarifs réglementés sont des maximums.')
                    ->columns(3)
                    ->schema([
                        $this->price('pickup_fee', 'Prise en charge'),
                        $this->price('minimum_fare', 'Course minimum'),
                        $this->price('day_price_per_km', 'Prix au km')
                            ->helperText('Tarif C, retour à vide : 2,48 € maximum en 2026.'),
                    ]),

                Section::make('Tarifs de nuit')
                    ->description('Aussi appliqués toute la journée les dimanches et jours fériés. La prise en charge et le minimum dépendent de l’heure de départ.')
                    ->columns(3)
                    ->schema([
                        $this->price('night_pickup_fee', 'Prise en charge'),
                        $this->price('night_minimum_fare', 'Course minimum'),
                        $this->price('night_price_per_km', 'Prix au km')
                            ->helperText('Tarif D, retour à vide : 3,36 € maximum en 2026.'),
                        $this->time('night_starts_at', 'Début de la nuit')->rule('after:data.night_ends_at')
                            ->validationMessages(['after' => 'La nuit doit commencer le soir, après l’heure de fin du matin.']),
                        $this->time('night_ends_at', 'Fin de la nuit'),
                    ]),

                Section::make('Paiement')
                    ->schema([
                        Toggle::make('online_payment')
                            ->label('Paiement en ligne')
                            ->helperText('Activé : le client paie par carte avant la confirmation. Désactivé : il paie sur place, et reçoit la confirmation tout de suite.')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                $missing = TaxiFare::missingPaymentKeys();

                                if ($value && $missing !== []) {
                                    $fail('Ajoutez d’abord dans le fichier .env : '.implode(', ', $missing).'.');
                                }
                            }),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Enregistrer')->submit('save')->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    #[Exposed]
    public function save(): void
    {
        TaxiFare::current()->fill($this->form->getState())->save();

        Notification::make()->success()->title('Tarifs enregistrés')->send();
    }

    /**
     * Filament's numeric() is avoided because it converts the value to a float.
     */
    private function price(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->type('number')
            ->step('0.01')
            ->suffix('€')
            ->required()
            ->rules(['numeric', 'min:0', 'max:9999', 'decimal:0,2']);
    }

    private function time(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->type('time')->required()->rule('date_format:H:i');
    }
}
