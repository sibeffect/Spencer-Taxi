<?php

namespace Sibeffect\SpencerTaxi\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Sibeffect\SpencerTaxi\Models\Booking;

class BookingMail extends Mailable
{
    public function __construct(public Booking $booking, public bool $isForCompany) {}

    public function envelope(): Envelope
    {
        return $this->isForCompany
            ? new Envelope(
                replyTo: [new Address($this->booking->email, $this->booking->fullName())],
                subject: "Nouvelle course {$this->booking->reference()} : {$this->booking->formattedDeparture()}",
            )
            : new Envelope(subject: "Votre course {$this->booking->reference()} est confirmée");
    }

    public function content(): Content
    {
        return new Content(view: 'spencer-taxi::emails.booking');
    }
}
