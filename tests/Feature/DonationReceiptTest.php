<?php

namespace Tests\Feature;

use App\Actions\ConfirmDonation;
use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use App\Mail\DonationReceived;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DonationReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_don_confirme_declenche_l_email_de_remerciement_avec_recu(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
            'donor_email' => 'marie@example.com',
        ]);

        app(ConfirmDonation::class)->handle($don, 'SUCCESSFUL');

        Mail::assertSent(DonationReceived::class, function (DonationReceived $mail) use ($don) {
            return $mail->hasTo('marie@example.com')
                && $mail->donation->is($don)
                && count($mail->attachments()) === 1;
        });
    }

    public function test_un_don_deja_confirme_ne_renvoie_pas_un_second_email(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Successful,
            'paid_at' => now(),
            'channel' => DonationChannel::MobileMoney,
            'donor_email' => 'marie@example.com',
        ]);

        app(ConfirmDonation::class)->handle($don, 'SUCCESSFUL');

        Mail::assertNothingSent();
    }

    public function test_un_don_echoue_n_envoie_pas_d_email_de_remerciement(): void
    {
        Mail::fake();

        $don = Donation::factory()->create([
            'status' => DonationStatus::Pending,
            'channel' => DonationChannel::MobileMoney,
        ]);

        app(ConfirmDonation::class)->handle($don, 'FAILED');

        Mail::assertNothingSent();
    }

    public function test_le_recu_pdf_est_reellement_joint_hors_mail_fake(): void
    {
        // Sans Mail::fake() : reproduit exactement ce qui se passe lors d'un envoi reel,
        // pour garantir que le PDF n'est pas uniquement genere sous simulation de test.
        $don = Donation::factory()->create([
            'reference' => 'EXI-TESTPDF01',
            'status' => DonationStatus::Successful,
            'paid_at' => now(),
        ]);

        $mail = new DonationReceived($don);

        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('recu-don-EXI-TESTPDF01.pdf', $attachments[0]->as);
        $this->assertSame('application/pdf', $attachments[0]->mime);
    }
}
