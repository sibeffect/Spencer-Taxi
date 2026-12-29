<?php

namespace Sibeffect\SpencerTaxi\Services;

use Illuminate\Support\Facades\Mail;
use Sibeffect\SpencerCore\Facades\CompanySettings;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Mail\BookingMail;
use Sibeffect\SpencerTaxi\Models\Booking;
use Throwable;

class BookingConfirmation
{
    public function markAsPaid(Booking $booking): void
    {
        // The return of the customer and the webhook can arrive together: only
        // one of them updates the row, and sends the emails.
        $isFirst = Booking::query()
            ->whereKey($booking->id)
            ->where('status', BookingStatus::AwaitingPayment)
            ->update(['status' => BookingStatus::Confirmed, 'paid_at' => now()]) === 1;

        $booking->refresh();

        if ($isFirst) {
            $this->send($booking);
        }
    }

    /**
     * The company must hear of the ride even if its settings cannot be read.
     */
    private function companyAddress(): string
    {
        return rescue(fn (): ?string => CompanySettings::getEmail()) ?: config('mail.from.address');
    }

    /**
     * A mail server that is down must not lose the booking.
     */
    public function send(Booking $booking): void
    {
        try {
            Mail::to($booking->email)->send(new BookingMail($booking, isForCompany: false));
            $booking->update(['confirmation_sent_at' => now()]);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            Mail::to($this->companyAddress())->send(new BookingMail($booking, isForCompany: true));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
