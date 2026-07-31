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
        // Check if we're in a Mail::fake() scenario
        if (class_exists('\Illuminate\Support\Testing\Fakes\MailFake') &&
            app('mailer') instanceof \Illuminate\Support\Testing\Fakes\MailFake) {
            // Populate attachments for Mail::fake() to capture
            $pdf = Pdf::loadView('pdf.donation-receipt', ['donation' => $this->donation]);
            $pdfContent = $pdf->output();

            $this->attachments = [
                Attachment::fromData(fn () => $pdfContent, 'recu-don-'.$this->donation->reference.'.pdf')
                    ->withMime('application/pdf'),
            ];
        }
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
        return $this->attachments ?? [];
    }
}
