{{-- Published with: php artisan vendor:publish --tag=spencer-taxi-views --}}
@php($key = config('spencer-taxi.google.key'))

<div
    {{ $attributes->class('space-y-4') }}
    data-spencer-taxi="{{ json_encode(['key' => $key, 'mapId' => config('spencer-taxi.google.map_id'), 'bounds' => config('spencer-taxi.bounds'), 'timeZone' => config('spencer-taxi.timezone'), 'estimateUrl' => route('spencer-taxi.estimate')]) }}"
>
    @foreach (['start' => ['A', 'Départ'], 'end' => ['B', 'Destination']] as $field => [$letter, $label])
        <div class="relative" data-field="{{ $field }}">
            <label for="taxi-{{ $field }}" class="block text-sm font-medium">{{ $letter }}. {{ $label }}</label>
            <input id="taxi-{{ $field }}" type="text" autocomplete="off" placeholder="Rechercher une adresse ou un lieu"
                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="taxi-{{ $field }}-list"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
            <ul id="taxi-{{ $field }}-list" role="listbox" aria-label="Adresses proposées" hidden
                class="absolute inset-x-0 z-20 mt-1 max-h-80 overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 text-gray-900 shadow-lg"></ul>
            <template>
                <li role="option" class="cursor-pointer px-3 py-2 aria-selected:bg-gray-100">
                    <span data-main class="block font-medium"></span>
                    <span data-secondary class="block text-sm text-gray-600"></span>
                </li>
            </template>
        </div>
    @endforeach

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="taxi-date" class="block text-sm font-medium">Date de départ</label>
            <input id="taxi-date" type="date" required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>
        <div>
            <label for="taxi-time" class="block text-sm font-medium">Heure de départ</label>
            <input id="taxi-time" type="time" required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>
    </div>

    <p data-message role="alert" class="text-sm text-red-600" @if ($key) hidden @endif>
        @unless ($key)
            La carte n’est pas disponible : la clé GOOGLE_MAPS_API_KEY n’est pas configurée.
        @endunless
    </p>

    <p data-summary aria-live="polite" class="font-medium" hidden></p>

    <div data-price aria-live="polite" class="rounded-lg border border-gray-200 p-4" hidden>
        <p class="flex items-baseline justify-between gap-4 text-lg font-semibold">
            <span>Prix estimé</span>
            <span data-total></span>
        </p>
        <ul data-lines class="mt-2 text-sm"></ul>
        <p class="mt-2 text-sm text-gray-600">
            Estimation pour un retour du taxi à vide. L’attente, les suppléments et le trajet du taxi jusqu’à vous ne sont pas compris.
        </p>
    </div>

    <div data-map role="region" aria-label="Carte du trajet" class="rounded-lg" style="height: 24rem; isolation: isolate" @unless ($key) hidden @endunless></div>
</div>

@once
    @include('spencer-taxi::route-calculator-script')
@endonce
