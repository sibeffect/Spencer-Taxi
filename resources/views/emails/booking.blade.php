<!DOCTYPE html>
<html lang="fr">
    <body style="margin: 0; padding: 24px; font-family: sans-serif; font-size: 16px; line-height: 1.5; color: #111827;">
        <div style="max-width: 560px; margin: 0 auto;">
            @if ($isForCompany)
                <h1 style="font-size: 20px;">Nouvelle course</h1>

                @include('spencer-taxi::booking-details', ['extra' => [
                    'Client' => $booking->fullName(),
                    'Téléphone' => $booking->phone,
                    'E-mail' => $booking->email,
                    'Remarque' => $booking->notes,
                ]])

                @unless ($booking->is_route_verified)
                    <p>La distance n’a pas été vérifiée auprès de Google. Contrôlez le trajet avant de partir.</p>
                @endunless

                <p><a href="{{ $booking->mapsUrl() }}">Ouvrir le trajet dans Google Maps</a></p>
            @else
                <h1 style="font-size: 20px;">Votre course est confirmée</h1>

                <p>Bonjour {{ $booking->first_name }},</p>
                <p>Nous avons bien enregistré votre course.</p>

                @include('spencer-taxi::booking-details')

                <p>L’attente et les suppléments éventuels ne sont pas compris dans ce prix.</p>
                <p><a href="{{ $booking->url() }}">Voir ma course</a></p>
            @endif
        </div>
    </body>
</html>
