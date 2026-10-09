<?php

namespace App\Http\Controllers;

use App\Enums\DonationPledgeStatus;
use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Membership;
use App\Models\Volunteer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// L'inscription ne vérifie plus l'adresse email : tout ce qui est retrouvé par email
// (historique des dons, export, anonymisation) est réservé aux comptes déjà vérifiés,
// sinon n'importe qui pourrait s'inscrire avec l'email d'un donateur et accéder à ses dons.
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

        $donations = $user->hasVerifiedEmail()
            ? Donation::where('donor_email', $user->email)->orderByDesc('created_at')->get()
            : collect();

        return view('member.dashboard', [
            'user' => $user,
            'currentMembership' => $currentMembership,
            'referrals' => $user->referrals()->orderByDesc('created_at')->get(),
            'availableCredit' => $availableCredit,
            'donations' => $donations,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();

        $donnees = [
            'profil' => $user->only(['name', 'email', 'phone', 'created_at']),
            'dons' => $user->hasVerifiedEmail()
                ? Donation::where('donor_email', $user->email)
                    ->get(['reference', 'amount', 'currency', 'status', 'paid_at', 'created_at'])
                : [],
            'adhesions' => Membership::where('user_id', $user->id)
                ->get(['status', 'amount', 'currency', 'started_at', 'expires_at']),
        ];

        return response()->streamDownload(function () use ($donnees) {
            echo json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'mes-donnees-exister.json', ['Content-Type' => 'application/json']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password' => ['required'],
        ]);

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return back()->withErrors([
                'password' => 'Le mot de passe est incorrect.',
            ]);
        }

        // Se déconnecter avant de supprimer l'utilisateur : le cycle du "remember token"
        // déclenché par Auth::logout() enregistre le modèle (UPDATE). Fait après la
        // suppression, ce même appel recréerait la ligne users (INSERT), puisque le
        // modèle Eloquent conserve son id en mémoire après delete().
        Auth::logout();

        DB::transaction(function () use ($user) {
            if ($user->hasVerifiedEmail()) {
                Donation::where('donor_email', $user->email)->update([
                    'donor_name' => 'Donateur anonymisé',
                    'donor_email' => null,
                    'donor_phone' => null,
                ]);

                DonationPledge::where('donor_email', $user->email)->update([
                    'status' => DonationPledgeStatus::Cancelled,
                    'donor_name' => 'Donateur anonymisé',
                    'donor_email' => null,
                    'donor_phone' => null,
                ]);
            }

            Volunteer::where('user_id', $user->id)->update([
                'full_name' => 'Bénévole anonymisé',
                'email' => 'anonymise@exister-org.invalid',
                'phone' => null,
                'motivation' => null,
            ]);

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Votre compte a été supprimé.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $emailChanged = $data['email'] !== $user->email;
        $passwordChanged = ! empty($data['password']);

        // Changer l'email ou le mot de passe est sensible (prise de contrôle de compte en cas
        // de session compromise) : on exige le mot de passe actuel avant d'appliquer l'un ou
        // l'autre, même si le reste du profil (nom, téléphone) ne le demande pas.
        if ($emailChanged || $passwordChanged) {
            if (! Hash::check((string) $request->input('current_password'), $user->password)) {
                return back()->withInput()->withErrors([
                    'current_password' => 'Le mot de passe actuel est incorrect. Il est requis pour modifier votre email ou votre mot de passe.',
                ]);
            }
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        if ($emailChanged) {
            // Une nouvelle adresse n'hérite jamais de la vérification de l'ancienne : sinon un
            // membre vérifié pourrait saisir l'email d'un donateur et voir ses dons.
            $user->email_verified_at = null;
        }

        if ($passwordChanged) {
            $user->password = bcrypt($data['password']);
        }

        $user->save();

        return redirect()->route('dashboard')->with('status', 'Profil mis à jour.');
    }
}
