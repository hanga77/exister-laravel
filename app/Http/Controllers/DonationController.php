<?php

namespace App\Http\Controllers;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use App\Services\Payments\CamPayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function show(): View
    {
        return view('donations.create', [
            'projects' => Project::published()->orderBy('title')->get(),
            'title' => 'Faire un don',
            'description' => "Soutenez les orphelinats et foyers accompagnés par Exister en faisant un don.",
        ]);
    }

    public function store(Request $request, CamPayGateway $campay, PayPalGateway $paypal): RedirectResponse
    {
        $data = $request->validate([
            'donor_name' => ['required', 'string', 'max:255'],
            'donor_email' => ['required', 'email', 'max:255'],
            'donor_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1'],
            'channel' => ['required', 'in:mobile_money,paypal'],
            'frequency' => ['required', 'in:once,monthly'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $isPaypal = $data['channel'] === DonationChannel::Paypal->value;
        $currency = $isPaypal ? 'EUR' : 'XAF';

        if (! $isPaypal && $data['amount'] < 500) {
            return back()->withErrors(['amount' => 'Le montant minimum est de 500 XAF.'])->withInput();
        }

        if ($isPaypal && $data['frequency'] === 'monthly') {
            return back()->withErrors([
                'frequency' => 'Le don mensuel n\'est pas encore disponible via PayPal. Merci de choisir Mobile Money pour un don récurrent, ou un don ponctuel via PayPal.',
            ])->withInput();
        }

        $reference = 'EXI-'.strtoupper(Str::random(10));

        $pledge = null;
        if ($data['frequency'] === 'monthly' && ! $isPaypal) {
            $pledge = DonationPledge::create([
                'donor_name' => $data['donor_name'],
                'donor_email' => $data['donor_email'],
                'donor_phone' => $data['donor_phone'],
                'amount' => $data['amount'],
                'currency' => $currency,
                'channel' => DonationChannel::MobileMoney,
                'status' => DonationPledgeStatus::Active,
                'project_id' => $data['project_id'] ?? null,
                'next_reminder_at' => now()->addMonthNoOverflow(),
            ]);
        }

        $donation = Donation::create([
            'reference' => $reference,
            'donor_name' => $data['donor_name'],
            'donor_email' => $data['donor_email'],
            'donor_phone' => $data['donor_phone'],
            'amount' => $data['amount'],
            'currency' => $currency,
            'channel' => $isPaypal ? DonationChannel::Paypal : DonationChannel::MobileMoney,
            'status' => DonationStatus::Pending,
            'project_id' => $data['project_id'] ?? null,
            'donation_pledge_id' => $pledge?->id,
        ]);

        if ($isPaypal) {
            try {
                $result = $paypal->createOrder([
                    'amount' => number_format((float) $data['amount'], 2, '.', ''),
                    'currency' => 'EUR',
                    'reference' => $reference,
                    'return_url' => route('donate.return'),
                    'cancel_url' => route('donate.return'),
                ]);
            } catch (\RuntimeException $e) {
                Log::error('Don PayPal impossible à créer', ['reference' => $reference, 'erreur' => $e->getMessage()]);
                $donation->update(['status' => DonationStatus::Failed]);

                return back()->withInput()->withErrors([
                    'amount' => 'Le service de paiement PayPal est momentanément indisponible. Merci de réessayer dans quelques instants.',
                ]);
            }

            $donation->update(['provider_reference' => $result['order_id']]);

            return redirect()->away($result['approve_url']);
        }

        [$firstName, $lastName] = $this->splitName($data['donor_name']);

        try {
            $result = $campay->getPaymentLink([
                'amount' => (string) $data['amount'],
                'currency' => 'XAF',
                'description' => 'Don Exister',
                'external_reference' => $reference,
                'redirect_url' => route('donate.return'),
                'failure_redirect_url' => route('donate.return'),
                'from' => $data['donor_phone'],
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $data['donor_email'],
                'payment_options' => 'MOMO,OM',
            ]);
        } catch (\RuntimeException $e) {
            Log::error('Don CamPay impossible à créer', ['reference' => $reference, 'erreur' => $e->getMessage()]);
            $donation->update(['status' => DonationStatus::Failed]);
            $pledge?->update(['status' => DonationPledgeStatus::Cancelled]);

            return back()->withInput()->withErrors([
                'amount' => 'Le service de paiement CamPay est momentanément indisponible. Merci de réessayer dans quelques instants.',
            ]);
        }

        $donation->update(['provider_reference' => $result['reference']]);

        return redirect()->away($result['link']);
    }

    public function returned(): View
    {
        return view('donations.return');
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
