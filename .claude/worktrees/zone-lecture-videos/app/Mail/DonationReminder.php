<?php

namespace App\Mail;

use App\Models\DonationPledge;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly DonationPledge $pledge,
        public readonly string $paymentLink,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre don mensuel à Exister');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.donation-reminder');
    }
}
