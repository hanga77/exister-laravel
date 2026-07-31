<?php

namespace App\Http\Controllers;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Project;
use App\Services\Payments\CamPayGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function show(): View
    {
        return view('donations.create', [
            'projects' => Project::published()->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request, CamPayGateway $campay): RedirectResponse
    {
        $data = $request->validate([
            'donor_name' => ['required', 'string', 'max:255'],
            'donor_email' => ['required', 'email', 'max:255'],
            'donor_phone' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:500'],
            'channel' => ['required', 'in:mobile_money'],
            'frequency' => ['required', 'in:once,monthly'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $reference = 'EXI-'.strtoupper(Str::random(10));

        $pledge = null;
        if ($data['frequency'] === 'monthly') {
            $pledge = DonationPledge::create([
                'donor_name' => $data['donor_name'],
                'donor_email' => $data['donor_email'],
                'donor_phone' => $data['donor_phone'],
                'amount' => $data['amount'],
                'currency' => 'XAF',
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
            'currency' => 'XAF',
            'channel' => DonationChannel::MobileMoney,
            'status' => DonationStatus::Pending,
            'project_id' => $data['project_id'] ?? null,
            'donation_pledge_id' => $pledge?->id,
        ]);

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
        } catch (\RuntimeException) {
            $donation->update(['status' => DonationStatus::Failed]);
            $pledge?->update(['status' => DonationPledgeStatus::Cancelled]);

            return back()->withInput()->withErrors([
                'amount' => "Le service de paiement CamPay est momentanément indisponible. Merci de réessayer dans quelques instants.",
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
