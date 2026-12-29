@php($isConfirmed = $booking->status === \Sibeffect\SpencerTaxi\Enums\BookingStatus::Confirmed)
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="referrer" content="no-referrer">
        <title>Votre course - {{ config('app.name') }}</title>
        <style>
            body { margin: 0; padding: 24px; background: #f9fafb; color: #111827; font: 16px/1.5 ui-sans-serif, system-ui, sans-serif; }
            main { max-width: 560px; margin: 24px auto; padding: 24px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; }
            h1 { margin: 0 0 8px; font-size: 24px; }
            .button { display: inline-block; padding: 12px 20px; border-radius: 8px; background: #111827; color: #fff; font-weight: 500; text-decoration: none; }
            .error { color: #b91c1c; }
        </style>
    </head>
    <body>
        <main>
            @if ($isConfirmed)
                <h1>Votre course est confirmée</h1>
                @if ($booking->confirmation_sent_at)
                    <p>Un e-mail de confirmation a été envoyé à {{ $booking->email }}.</p>
                @else
                    <p>L’e-mail de confirmation n’a pas pu être envoyé. Gardez l’adresse de cette page.</p>
                @endif
            @else
                <h1>Votre course n’est pas encore payée</h1>
                <p>Elle sera confirmée après le paiement.</p>
            @endif

            @if ($error)
                <p class="error" role="alert">{{ $error }}</p>
            @endif

            @include('spencer-taxi::booking-details')

            @if ($canPay)
                <p><a class="button" href="{{ route('spencer-taxi.bookings.pay', $booking->token) }}">Payer {{ $booking->formattedPrice() }}</a></p>
            @elseif (! $isConfirmed && ! $error)
                <p>L’heure de départ est passée : cette course ne peut plus être payée.</p>
            @endif

            <p><a href="{{ url('/') }}">Retour au site</a></p>
        </main>
    </body>
</html>
