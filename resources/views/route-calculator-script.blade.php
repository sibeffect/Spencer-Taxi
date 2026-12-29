<script type="module">
    let googleMaps;

    function loadGoogleMaps(key) {
        return googleMaps ??= new Promise((resolve, reject) => {
            window.spencerTaxiReady = resolve;
            const url = new URL('https://maps.googleapis.com/maps/api/js');
            url.search = new URLSearchParams({ key, v: 'weekly', language: 'fr', loading: 'async', callback: 'spencerTaxiReady' });
            document.head.append(Object.assign(document.createElement('script'), { src: url, onerror: reject }));
        });
    }

    async function start(root) {
        const { key, mapId, bounds, timeZone, estimateUrl, bookingUrl } = JSON.parse(root.dataset.spencerTaxi);
        const message = root.querySelector('[data-message]');
        const summary = root.querySelector('[data-summary]');
        const price = root.querySelector('[data-price]');
        const form = root.querySelector('[data-booking]');
        const formMessage = form.querySelector('[data-booking-message]');
        const button = form.querySelector('button');
        const mapElement = root.querySelector('[data-map]');
        const day = root.querySelector('input[type=date]');
        const time = root.querySelector('input[type=time]');

        const show = (element, text) => {
            element.textContent = text;
            element.hidden = text === '';
        };

        // Dates and times are those of the territory, wherever the visitor is.
        // The Swedish format is 2026-01-31 14:05:00.
        const local = (date) => date.toLocaleString('sv-SE', { timeZone });
        const isoDate = (date) => local(date).slice(0, 10);
        const clock = (date) => local(date).slice(11, 16);

        function fromLocal(day, time) {
            const utc = new Date(`${day}T${time}Z`);
            const offset = new Date(`${local(utc).replace(' ', 'T')}Z`) - utc;

            return new Date(utc - offset);
        }

        day.value = day.min = isoDate(new Date());
        time.value = clock(new Date());

        // Opens the calendar wherever the field is clicked, not only on its icon.
        day.addEventListener('click', () => day.showPicker?.());

        if (! key) return;

        // Called by Google when the key is refused.
        window.gm_authFailure = () => document.querySelectorAll('[data-spencer-taxi] [data-message]')
            .forEach((element) => show(element, 'Google Maps a refusé la clé. Vérifiez la clé, ses restrictions et la facturation.'));

        let maps, places, routes, marker;

        try {
            await loadGoogleMaps(key);
            [maps, places, routes, marker] = await Promise.all(
                ['maps', 'places', 'routes', 'marker'].map((name) => google.maps.importLibrary(name)),
            );
        } catch (error) {
            console.error(error);

            return show(message, 'Google Maps n’a pas pu être chargé. Rechargez la page.');
        }

        const map = new maps.Map(mapElement, { mapId, streetViewControl: false, mapTypeControl: false });
        map.fitBounds(bounds);

        const chosen = { start: null, end: null };
        const pins = {};
        let lines = [];
        let lastRequest = 0;
        // What is booked: set with the price, null when anything changes.
        let ride = null;

        // Null when the date or the time is missing.
        function departure() {
            if (! day.value || ! time.value) return null;

            const now = new Date();
            const date = fromLocal(day.value, time.value);
            const isNow = day.value === isoDate(now) && time.value === clock(now);
            const tomorrow = new Date(now.getTime() + 24 * 60 * 60 * 1000);

            const label = {
                [isoDate(now)]: 'aujourd’hui',
                [isoDate(tomorrow)]: 'demain',
            }[day.value] ?? date.toLocaleDateString('fr-FR', { timeZone, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

            return { date: isNow ? now : date, isNow, isPast: ! isNow && date < now, label };
        }

        async function updateRoute() {
            const request = ++lastRequest;

            lines.forEach((line) => line.setMap(null));
            lines = [];
            show(summary, '');
            show(message, '');
            price.hidden = true;
            form.hidden = true;
            show(formMessage, '');
            ride = null;

            if (! chosen.start || ! chosen.end) return;

            const chosenDeparture = departure();
            if (! chosenDeparture) return show(message, 'Choisissez une date et une heure de départ.');
            if (chosenDeparture.isPast) return show(message, 'Ce départ est déjà passé. Choisissez une autre date ou une autre heure.');

            const { date, isNow, label } = chosenDeparture;
            let route;

            try {
                const result = await routes.Route.computeRoutes({
                    origin: chosen.start,
                    destination: chosen.end,
                    travelMode: 'DRIVING',
                    routingPreference: 'TRAFFIC_AWARE',
                    // Google refuses a time in the past, even by a second.
                    ...(isNow ? {} : { departureTime: date }),
                    fields: ['path', 'distanceMeters', 'durationMillis', 'viewport'],
                });
                route = result.routes?.[0];
            } catch (error) {
                console.error(error);
                if (request === lastRequest) show(message, 'Le trajet n’a pas pu être calculé. Réessayez.');

                return;
            }

            // Another address or time was chosen in the meantime.
            if (request !== lastRequest) return;
            if (! route) return show(message, 'Aucun trajet en voiture entre ces deux adresses.');

            lines = route.createPolylines();
            lines.forEach((line) => {
                line.setOptions({ strokeColor: '#2563eb', strokeWeight: 5 });
                line.setMap(map);
            });
            map.fitBounds(route.viewport, 48);

            const minutes = Math.max(1, Math.round(route.durationMillis / 60000));
            const duration = minutes < 60 ? `${minutes} min` : `${Math.floor(minutes / 60)} h ${String(minutes % 60).padStart(2, '0')}`;
            const distance = (route.distanceMeters / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 });
            const arrival = new Date(date.getTime() + route.durationMillis);

            show(summary, `${distance} km · ${duration} · départ ${label} à ${clock(date)}, arrivée vers ${clock(arrival)}`);

            await updatePrice(request, route, `${isoDate(date)} ${clock(date)}`);
        }

        async function updatePrice(request, route, departure) {
            const trip = {
                distance: Math.max(1, route.distanceMeters),
                duration: Math.max(1, Math.round(route.durationMillis / 1000)),
                departure,
            };
            const url = new URL(estimateUrl);
            url.search = new URLSearchParams(trip);

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (! response.ok) throw new Error(`Estimate: HTTP ${response.status}`);
                const estimate = await response.json();
                if (request !== lastRequest) return;

                ride = {
                    ...trip,
                    submission: uuid(),
                    start_place_id: chosen.start.id,
                    start_label: root.querySelector('#taxi-start').value,
                    end_place_id: chosen.end.id,
                    end_label: root.querySelector('#taxi-end').value,
                };
                showPrice(estimate);
                form.hidden = false;
            } catch (error) {
                console.error(error);
                if (request === lastRequest) show(message, 'Le prix n’a pas pu être calculé. Réessayez.');
            }
        }

        function showPrice(estimate) {
            ride.expected_price = estimate.price;
            price.querySelector('[data-total]').textContent = estimate.total;
            price.querySelector('[data-lines]').replaceChildren(...estimate.lines.map((line) => {
                const item = document.createElement('li');
                item.className = 'taxi-line';
                item.append(...[line.label, line.amount].map((text) => Object.assign(document.createElement('span'), { textContent: text })));

                return item;
            }));
            price.hidden = false;
        }

        // crypto.randomUUID() only exists on secure pages.
        const uuid = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (digit) =>
            (digit ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> digit / 4).toString(16));

        function showErrors(errors) {
            form.querySelectorAll('[data-error]').forEach((element) => {
                const text = errors[element.dataset.error]?.[0] ?? '';
                show(element, text);
                form.elements[element.dataset.error].setAttribute('aria-invalid', String(text !== ''));
            });
            form.querySelector('[aria-invalid=true]')?.focus();
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (! ride || button.disabled) return;

            const booked = ride;
            button.disabled = true;
            showErrors({});
            show(formMessage, '');

            try {
                const response = await fetch(bookingUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ...Object.fromEntries(new FormData(form)), ...booked }),
                });
                const result = await response.json();

                // The button stays disabled until the next page is displayed.
                if (response.ok) return window.location.assign(result.url);

                if (response.status === 422) {
                    showErrors(result.errors);
                    const other = Object.entries(result.errors).find(([name]) => ! form.elements[name]);
                    if (other) show(formMessage, other[1][0]);
                } else if (response.status === 409 && booked === ride) {
                    showPrice(result.estimate);
                    show(formMessage, result.message);
                } else {
                    show(formMessage, {
                        429: 'Trop de demandes. Réessayez dans une minute.',
                        503: result.message,
                    }[response.status] ?? 'La course n’a pas pu être enregistrée. Réessayez.');
                }
            } catch (error) {
                console.error(error);
                show(formMessage, 'La connexion a échoué. Réessayez.');
            }

            button.disabled = false;
        });

        // The browser can display this page again, as it was, with "Back".
        window.addEventListener('pageshow', () => button.disabled = false);

        function choose(name, place) {
            chosen[name] = place;
            if (pins[name]) pins[name].map = null;
            pins[name] = null;

            if (place) {
                const pin = document.createElement('div');
                pin.textContent = name === 'start' ? 'A' : 'B';
                pin.style.cssText = 'background:#111827;color:#fff;font:600 14px sans-serif;width:28px;height:28px;line-height:28px;text-align:center;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px #0006';
                pins[name] = new marker.AdvancedMarkerElement({ map, position: place.location, content: pin });
                map.panTo(place.location);
            }

            updateRoute();
        }

        root.querySelectorAll('[data-field]').forEach((field) => {
            const name = field.dataset.field;
            const input = field.querySelector('input');
            const list = field.querySelector('ul');
            const template = field.querySelector('template');
            let predictions = [];
            let active = -1;
            let session = null;
            let timer;
            let lastSearch = 0;

            function close() {
                clearTimeout(timer);
                lastSearch++;
                predictions = [];
                active = -1;
                list.hidden = true;
                list.replaceChildren();
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
            }

            function activate(index) {
                active = index;
                [...list.children].forEach((item, position) => item.setAttribute('aria-selected', position === index));
                list.children[index].scrollIntoView({ block: 'nearest' });
                input.setAttribute('aria-activedescendant', list.children[index].id);
            }

            async function select(prediction) {
                input.value = prediction.text.toString();
                close();
                const text = input.value;
                const place = prediction.toPlace();

                try {
                    await place.fetchFields({ fields: ['location'] });
                } catch (error) {
                    console.error(error);

                    return show(message, 'Cette adresse n’a pas pu être chargée. Réessayez.');
                } finally {
                    // Google bills the search and the choice as one session.
                    session = null;
                }

                if (input.value === text) choose(name, place);
            }

            async function search() {
                const id = ++lastSearch;
                let suggestions;

                try {
                    session ??= new places.AutocompleteSessionToken();
                    ({ suggestions } = await places.AutocompleteSuggestion.fetchAutocompleteSuggestions({
                        input: input.value.trim(),
                        locationRestriction: bounds,
                        language: 'fr',
                        sessionToken: session,
                    }));
                } catch (error) {
                    console.error(error);
                    if (id === lastSearch) show(message, 'La recherche d’adresses ne répond pas. Réessayez.');

                    return;
                }

                // The text has changed in the meantime.
                if (id !== lastSearch) return;

                predictions = suggestions.map((suggestion) => suggestion.placePrediction).filter(Boolean);
                show(message, predictions.length ? '' : 'Aucune adresse trouvée.');
                active = -1;
                list.replaceChildren(...predictions.map((prediction, index) => {
                    const item = template.content.firstElementChild.cloneNode(true);
                    item.id = `${list.id}-${index}`;
                    item.querySelector('[data-main]').textContent = (prediction.mainText ?? prediction.text).toString();
                    item.querySelector('[data-secondary]').textContent = prediction.secondaryText?.toString() ?? '';
                    // Before the field loses the focus.
                    item.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                        select(prediction);
                    });

                    return item;
                }));
                list.hidden = predictions.length === 0;
                input.setAttribute('aria-expanded', String(! list.hidden));
            }

            input.addEventListener('input', () => {
                clearTimeout(timer);
                if (chosen[name]) choose(name, null);
                if (input.value.trim().length < 2) return close();
                timer = setTimeout(search, 250);
            });

            input.addEventListener('blur', close);

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') close();
                if (list.hidden) return;

                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    const step = event.key === 'ArrowDown' ? 1 : -1;
                    activate(active < 0 && step < 0 ? predictions.length - 1 : (active + step + predictions.length) % predictions.length);
                }

                if (event.key === 'Enter') {
                    event.preventDefault();
                    select(predictions[Math.max(active, 0)]);
                }
            });
        });

        day.addEventListener('change', updateRoute);
        time.addEventListener('change', updateRoute);
    }

    document.querySelectorAll('[data-spencer-taxi]').forEach(start);
</script>
