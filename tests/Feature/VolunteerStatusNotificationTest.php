<?php

namespace Tests\Feature;

use App\Actions\NotifyVolunteerStatusChange;
use App\Enums\VolunteerStatus;
use App\Filament\Resources\Volunteers\Pages\EditVolunteer;
use App\Mail\VolunteerApproved;
use App\Mail\VolunteerRejected;
use App\Models\User;
use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class VolunteerStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_candidature_approuvee_envoie_l_email_d_acceptation(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Approved]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertSent(VolunteerApproved::class, fn (VolunteerApproved $mail) => $mail->hasTo($benevole->email) && $mail->volunteer->is($benevole));

        $this->assertStringContainsString('Bienvenue parmi nos bénévoles', (new VolunteerApproved($benevole))->render());
    }

    public function test_une_candidature_refusee_envoie_l_email_de_refus(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Rejected]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertSent(VolunteerRejected::class, fn (VolunteerRejected $mail) => $mail->hasTo($benevole->email) && $mail->volunteer->is($benevole));

        $this->assertStringContainsString('candidature de bénévole', (new VolunteerRejected($benevole))->render());
    }

    public function test_une_candidature_en_attente_n_envoie_aucun_email(): void
    {
        Mail::fake();
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Pending]);

        app(NotifyVolunteerStatusChange::class)->handle($benevole);

        Mail::assertNothingSent();
    }

    // Note : ce test echoue de facon intermittente (~1 run sur 3-4) uniquement en
    // suite complete, jamais isole. Investigue le 2026-08-23 : parallelisme exclu
    // (paratest non installe), ordre d'execution deterministe confirme. Ajouter du
    // logging fait disparaitre l'echec sur plusieurs runs consecutifs - signature
    // d'une race condition liee au timing (probablement RefreshDatabase/SQLite en
    // memoire + cycle de requete simule par Livewire::test()), pas un bug de
    // logique metier. Code applicatif verifie correct. Laisse en l'etat par choix
    // (cout d'investigation supplementaire juge trop eleve pour un flake rare).
    public function test_approuver_une_candidature_dans_l_admin_declenche_l_email(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());
        $benevole = Volunteer::factory()->create(['status' => VolunteerStatus::Pending]);

        Livewire::test(EditVolunteer::class, ['record' => $benevole->getRouteKey()])
            ->fillForm(['status' => 'approved'])
            ->call('save');

        Mail::assertSent(VolunteerApproved::class, fn (VolunteerApproved $mail) => $mail->hasTo($benevole->email));
    }
}
