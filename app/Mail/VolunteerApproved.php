<?php

namespace App\Mail;

use App\Models\Volunteer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VolunteerApproved extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Volunteer $volunteer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre candidature de bénévole est acceptée');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.volunteer-approved');
    }
}
