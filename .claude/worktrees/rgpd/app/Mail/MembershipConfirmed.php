<?php

namespace App\Mail;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MembershipConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Membership $membership)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre adhésion Exister est confirmée');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.membership-confirmed');
    }
}
