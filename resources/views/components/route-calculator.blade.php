{{-- Published with: php artisan vendor:publish --tag=spencer-taxi-views --}}
@php
    $key = config('spencer-taxi.google.key');
    $isOnline = \Sibeffect\SpencerTaxi\Models\TaxiFare::current()->acceptsOnlinePayment();
@endphp

<div
    {{ $attributes->class('taxi-calculator taxi-stack') }}
    data-spencer-taxi="{{ json_encode(['key' => $key, 'mapId' => config('spencer-taxi.google.map_id'), 'bounds' => config('spencer-taxi.bounds'), 'timeZone' => config('spencer-taxi.timezone'), 'estimateUrl' => route('spencer-taxi.estimate'), 'bookingUrl' => route('spencer-taxi.bookings.store')]) }}"
>
    @foreach (['start' => ['A', 'Départ'], 'end' => ['B', 'Destination']] as $field => [$letter, $label])
        <div class="taxi-field" data-field="{{ $field }}">
            <label for="taxi-{{ $field }}" class="taxi-label">{{ $letter }}. {{ $label }}</label>
            <input id="taxi-{{ $field }}" type="text" autocomplete="off" placeholder="Rechercher une adresse ou un lieu"
                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="taxi-{{ $field }}-list"
                class="taxi-input">
            <ul id="taxi-{{ $field }}-list" role="listbox" aria-label="Adresses proposées" hidden
                class="taxi-list"></ul>
            <template>
                <li role="option" class="taxi-option">
                    <span data-main class="taxi-option-main"></span>
                    <span data-secondary class="taxi-help"></span>
                </li>
            </template>
        </div>
    @endforeach

    <div class="taxi-columns">
        <div>
            <label for="taxi-date" class="taxi-label">Date de départ</label>
            <input id="taxi-date" type="date" required class="taxi-input">
        </div>
        <div>
            <label for="taxi-time" class="taxi-label">Heure de départ</label>
            <input id="taxi-time" type="time" required class="taxi-input">
        </div>
    </div>

    <p data-message role="alert" class="taxi-error" @if ($key) hidden @endif>
        @unless ($key)
            La carte n’est pas disponible : la clé GOOGLE_MAPS_API_KEY n’est pas configurée.
        @endunless
    </p>

    <p data-summary aria-live="polite" class="taxi-summary" hidden></p>

    <div data-price aria-live="polite" class="taxi-card" hidden>
        <p class="taxi-line taxi-title">
            <span>Prix estimé</span>
            <span data-total></span>
        </p>
        <ul data-lines class="taxi-lines"></ul>
        <p class="taxi-help">
            Estimation pour un retour du taxi à vide. L’attente, les suppléments et le trajet du taxi jusqu’à vous ne sont pas compris.
        </p>
    </div>

    <form data-booking class="taxi-card taxi-stack" novalidate hidden>
        <h2 class="taxi-title">Commander cette course</h2>

        <div class="taxi-columns">
            @foreach ([
                'first_name' => ['Prénom', 'text', 'given-name', 80],
                'last_name' => ['Nom', 'text', 'family-name', 80],
                'email' => ['Adresse e-mail', 'email', 'email', 255],
                'phone' => ['Téléphone', 'tel', 'tel', 30],
            ] as $name => [$label, $type, $autocomplete, $length])
                <div>
                    <label for="taxi-{{ $name }}" class="taxi-label">{{ $label }} *</label>
                    <input id="taxi-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $length }}" required
                        aria-describedby="taxi-{{ $name }}-error" class="taxi-input">
                    <p id="taxi-{{ $name }}-error" data-error="{{ $name }}" class="taxi-error" hidden></p>
                </div>
            @endforeach
        </div>

        <div>
            <label for="taxi-notes" class="taxi-label">Remarque pour le chauffeur</label>
            <textarea id="taxi-notes" name="notes" rows="2" maxlength="500" placeholder="Numéro de vol, bagages, siège enfant…"
                aria-describedby="taxi-notes-error" class="taxi-input"></textarea>
            <p id="taxi-notes-error" data-error="notes" class="taxi-error" hidden></p>
        </div>

        <p class="taxi-help">
            {{ $isOnline ? 'Vous allez payer par carte sur la page sécurisée de Stripe.' : 'Vous paierez le chauffeur sur place.' }}
            Vos informations servent uniquement à organiser cette course.
        </p>

        <p data-booking-message role="alert" class="taxi-error" hidden></p>

        <button type="submit" class="taxi-button">
            {{ $isOnline ? 'Commander et payer' : 'Commander la course' }}
        </button>
    </form>

    <div data-map role="region" aria-label="Carte du trajet" class="taxi-map" @unless ($key) hidden @endunless></div>
</div>

@once
    @include('spencer-taxi::route-calculator-style')
    @include('spencer-taxi::route-calculator-script')
@endonce
