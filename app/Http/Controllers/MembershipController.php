<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmPayment;
use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Services\Payments\CamPayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function show(): View
    {
        return view('membership.pay');
    }

    public function store(Request $request, CamPayGateway $campay, PayPalGateway $paypal): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'channel' => ['required', 'in:mobile_money,paypal'],
        ]);

        $isPaypal = $data['channel'] === DonationChannel::Paypal->value;
        $currency = $isPaypal ? 'EUR' : 'XAF';

        if (! $isPaypal && $data['amount'] < 500) {
            return back()->withErrors(['amount' => 'Le montant minimum est de 500 XAF.'])->withInput();
        }

        $user = $request->user();

        // Lecture des crédits disponibles + création de l'adhésion + marquage des crédits
        // consommés dans UNE SEULE transaction verrouillée (lockForUpdate) : deux soumissions
        // concurrentes du même formulaire (double clic, requête rejouée) ne peuvent pas lire
        // et « dépenser » les mêmes crédits deux fois — la seconde transaction attend que la
        // première commite, puis ne voit plus que des crédits déjà consumed.
        [$membership, $creditsConsumed, $remainderDue] = DB::transaction(function () use ($user, $data, $isPaypal, $currency) {
            $creditsConsumed = [];
            $remainderDue = (string) $data['amount'];

            if (! $isPaypal) {
                [$creditsConsumed, $remainderDue] = $this->applyAvailableCredits($user->id, (string) $data['amount']);
            }

            $dates = $this->computeMembershipDates($user->id);

            $membership = Membership::create([
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'currency' => $currency,
                'channel' => $isPaypal ? DonationChannel::Paypal : DonationChannel::MobileMoney,
                'status' => MembershipStatus::Pending,
                'started_at' => $dates['started_at'],
                'expires_at' => $dates['expires_at'],
            ]);

            foreach ($creditsConsumed as $credit) {
                $credit->update(['status' => ReferralCreditStatus::Consumed, 'membership_id' => $membership->id]);
            }

            return [$membership, $creditsConsumed, $remainderDue];
        });

        if (bccomp($remainderDue, '0', 2) <= 0) {
            // Le paiement est entièrement couvert par le crédit : aucun appel prestataire,
            // mais on passe quand même par ConfirmPayment pour que l'email de confirmation et
            // l'éventuelle création d'un crédit pour le PROPRE parrain de ce membre (si cette
            // adhésion est sa toute première) se déclenchent exactement comme pour un paiement
            // confirmé par un prestataire — un seul point de passage, jamais deux chemins distincts.
            app(ConfirmPayment::class)->handle($membership, 'SUCCESSFUL');

            return redirect()->route('dashboard')->with('status', 'Votre adhésion a été activée grâce à votre crédit de parrainage.');
        }

        $reference = 'EXI-ADH-'.strtoupper(Str::random(10));

        if ($isPaypal) {
            try {
                $result = $paypal->createOrder([
                    'amount' => number_format((float) $remainderDue, 2, '.', ''),
                    'currency' => 'EUR',
                    'reference' => $reference,
                    'return_url' => route('dashboard'),
                    'cancel_url' => route('dashboard'),
                ]);
            } catch (\RuntimeException) {
                $this->revertConsumedCredits($creditsConsumed);
                $membership->delete();

                return back()->withInput()->withErrors([
                    'amount' => 'Le service de paiement PayPal est momentanément indisponible. Merci de réessayer dans quelques instants.',
                ]);
            }

            $membership->update(['provider_reference' => $result['order_id']]);

            return redirect()->away($result['approve_url']);
        }

        [$firstName, $lastName] = $this->splitName($user->name);

        try {
            $result = $campay->getPaymentLink([
                'amount' => $remainderDue,
                'currency' => 'XAF',
                'description' => 'Cotisation Exister',
                'external_reference' => $reference,
                'redirect_url' => route('dashboard'),
                'failure_redirect_url' => route('dashboard'),
                'from' => $user->phone ?? '',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email,
                'payment_options' => 'MOMO,OM',
            ]);
        } catch (\RuntimeException) {
            $this->revertConsumedCredits($creditsConsumed);
            $membership->delete();

            return back()->withInput()->withErrors([
                'amount' => 'Le service de paiement CamPay est momentanément indisponible. Merci de réessayer dans quelques instants.',
            ]);
        }

        $membership->update(['provider_reference' => $result['reference']]);

        return redirect()->away($result['link']);
    }

    /**
     * @param  array<int, ReferralCredit>  $creditsConsumed
     */
    private function revertConsumedCredits(array $creditsConsumed): void
    {
        foreach ($creditsConsumed as $credit) {
            $credit->update(['status' => ReferralCreditStatus::Available, 'membership_id' => null]);
        }
    }

    /**
     * @return array{0: array<int, ReferralCredit>, 1: string}
     */
    private function applyAvailableCredits(int $userId, string $amountDue): array
    {
        $availableCredits = ReferralCredit::where('referrer_id', $userId)
            ->where('status', ReferralCreditStatus::Available)
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();

        $totalConsumed = '0.00';
        $consumed = [];

        foreach ($availableCredits as $credit) {
            if (bccomp($totalConsumed, $amountDue, 2) >= 0) {
                break;
            }

            $totalConsumed = bcadd($totalConsumed, (string) $credit->amount, 2);
            $consumed[] = $credit;
        }

        $remainder = bccomp($totalConsumed, $amountDue, 2) >= 0
            ? '0.00'
            : bcsub($amountDue, $totalConsumed, 2);

        return [$consumed, $remainder];
    }

    /**
     * @return array{started_at: \Illuminate\Support\Carbon, expires_at: \Illuminate\Support\Carbon}
     */
    private function computeMembershipDates(int $userId): array
    {
        $activeMembership = Membership::where('user_id', $userId)
            ->where('status', MembershipStatus::Active)
            ->where('expires_at', '>=', now()->startOfDay())
            ->orderByDesc('expires_at')
            ->first();

        $startedAt = $activeMembership?->expires_at ?? now();

        return [
            'started_at' => $startedAt,
            'expires_at' => $startedAt->copy()->addYear(),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $parts = explode(' ', trim($fullName), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }
}
