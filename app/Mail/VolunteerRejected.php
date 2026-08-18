<?php

namespace App\Mail;

use App\Models\Volunteer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VolunteerRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Volunteer $volunteer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Concernant votre candidature de bénévole');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.volunteer-rejected');
    }
}
