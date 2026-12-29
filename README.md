# Spencer Taxi

Taxi package for the Spencer ecosystem. For now: search a start and a destination, choose a date and a time and see the route on a Google map with an estimated price, then book the ride, paid online or to the driver.

## Installation

```bash
composer require sibeffect/spencer-taxi
php artisan migrate
```

In the [Google Cloud console](https://console.cloud.google.com/), with billing enabled, activate **Maps JavaScript API**, **Places API (New)** and **Routes API**, then create an API key. It is visible in the browser, so restrict it to the domain of the site (HTTP referrers) and to these three APIs.

The routes that are booked are checked again by the server, with a second key that stays private. Restrict it to the IP address of the server, and to **Routes API** and **Places API (New)**. Without it, bookings are marked as not verified and online payment is not available.

```dotenv
GOOGLE_MAPS_API_KEY=your-browser-key
GOOGLE_MAPS_SERVER_KEY=your-private-key
# For production, a map ID created in the same console
GOOGLE_MAPS_MAP_ID=your-map-id
```

## Usage

```blade
<x-spencer-taxi::route-calculator />
```

The form has its own styles. Change its colors in the CSS of the application, or publish the views to change everything:

```css
.taxi-calculator.taxi-calculator { --taxi-accent: #b45309; }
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

## Bookings

The rides are listed in the administration, in the "Courses" page. The customer and the company receive an email when a ride is confirmed; the company address is the one of the company settings, or `MAIL_FROM_ADDRESS`.

"Paiement en ligne", in the "Tarifs taxi" page, decides what happens after the form:

- Off: the ride is confirmed at once, and paid to the driver.
- On: the customer pays on Stripe Checkout, and the ride is confirmed once Stripe says it is paid.

```dotenv
STRIPE_SECRET=sk_test_...
```

In the Stripe dashboard, add a webhook to `https://your-site/spencer-taxi/stripe/webhook` with the events `checkout.session.completed` and `checkout.session.async_payment_succeeded`. It confirms the rides of the customers who close their browser after paying. No signing secret is needed: the package asks Stripe for the state of the payment and ignores the rest of the event.

Refunds are made in the Stripe dashboard.

## Testing

```bash
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
