# Spencer Taxi

Taxi package for the Spencer ecosystem. For now: search a start and a destination, choose a date and a time and see the route on a Google map, with an estimated price.

## Installation

```bash
composer require sibeffect/spencer-taxi
php artisan migrate
```

In the [Google Cloud console](https://console.cloud.google.com/), with billing enabled, activate **Maps JavaScript API**, **Places API (New)** and **Routes API**, then create an API key. It is visible in the browser, so restrict it to the domain of the site (HTTP referrers) and to these three APIs.

```dotenv
GOOGLE_MAPS_API_KEY=your-key
# For production, a map ID created in the same console
GOOGLE_MAPS_MAP_ID=your-map-id
```

## Usage

```blade
<x-spencer-taxi::route-calculator />
```

The form uses Tailwind CSS. Add the package to the CSS file of the application:

```css
@source '../../vendor/sibeffect/spencer-taxi/resources/views';
```

The addresses are limited to the area set in `config/spencer-taxi.php`, Martinique by default.

```bash
php artisan vendor:publish --tag="spencer-taxi-config"
php artisan vendor:publish --tag="spencer-taxi-views"
```

## Fares

The fares are edited in the administration, in the "Tarifs taxi" page. Until they are saved, the maximums of Martinique in 2026 are used.

- Price = pickup fee + distance × price per km, with a minimum.
- The night fares apply at night, and all day on Sundays and public holidays. The distance of a ride that crosses both is shared in proportion to the time; the pickup fee and the minimum are those of the departure time.
- Waiting, supplements and the trip of the taxi to the customer are not included.

The price is an estimate: the distance comes from the browser. A booking will have to check the route from the server.

## Testing

```bash
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
