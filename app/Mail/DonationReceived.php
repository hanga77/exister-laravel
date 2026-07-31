<?php

namespace App\Mail;

use App\Models\Donation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Donation $donation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Merci pour votre don à Exister');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.donation-received');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdf = Pdf::loadView('pdf.donation-receipt', ['donation' => $this->donation]);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'recu-don-'.$this->donation->reference.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
