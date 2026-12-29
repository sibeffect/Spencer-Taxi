{{-- Used by the page and by the emails, which only support inline styles. --}}
<table role="presentation" style="width: 100%; border-collapse: collapse; margin: 16px 0;">
    @foreach (array_filter([
        'Référence' => $booking->reference(),
        'Départ' => $booking->start_label,
        'Destination' => $booking->end_label,
        'Date' => $booking->formattedDeparture(),
        'Distance' => number_format($booking->distance / 1000, 1, ',', ' ').' km',
        'Prix estimé' => $booking->formattedPrice(),
        'Paiement' => $booking->paid_at ? 'Payé en ligne' : $booking->payment_method->getLabel(),
        ...($extra ?? []),
    ]) as $label => $value)
        <tr>
            <th scope="row" style="text-align: left; vertical-align: top; padding: 6px 16px 6px 0; font-weight: 400; color: #6b7280; white-space: nowrap;">{{ $label }}</th>
            <td style="padding: 6px 0;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
