<?php

namespace App\Http\Controllers;

use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Donation;
use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberDashboardController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $currentMembership = Membership::where('user_id', $user->id)
            ->where('status', MembershipStatus::Active)
            ->orderByDesc('expires_at')
            ->first();

        $availableCredit = $user->referralCredits()
            ->where('status', ReferralCreditStatus::Available)
            ->get()
            ->reduce(fn (string $total, $credit) => bcadd($total, (string) $credit->amount, 2), '0.00');

        $donations = Donation::where('donor_email', $user->email)
            ->orderByDesc('created_at')
            ->get();

        return view('member.dashboard', [
            'user' => $user,
            'currentMembership' => $currentMembership,
            'referrals' => $user->referrals()->orderByDesc('created_at')->get(),
            'availableCredit' => $availableCredit,
            'donations' => $donations,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = bcrypt($data['password']);
        }

        $user->save();

        return redirect()->route('dashboard')->with('status', 'Profil mis à jour.');
    }
}
