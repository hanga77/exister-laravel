@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Mon compte</h1>

        @session('status')
            <p class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ $value }}</p>
        @endsession

        <div class="mt-8 grid gap-8 md:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-brand-dark">Adhésion</h2>
                @if ($currentMembership && $currentMembership->expires_at->greaterThanOrEqualTo(today()))
                    <p class="mt-2 text-gray-600">
                        Adhésion active jusqu'au <strong>{{ $currentMembership->expires_at->format('d/m/Y') }}</strong>.
                    </p>
                @elseif ($currentMembership)
                    <p class="mt-2 text-gray-600">
                        Votre adhésion a expiré le <strong>{{ $currentMembership->expires_at->format('d/m/Y') }}</strong>.
                    </p>
                @else
                    <p class="mt-2 text-gray-600">{{ "Vous n'avez pas encore d'adhésion active." }}</p>
                @endif
                <a href="{{ route('membership.pay.show') }}" class="mt-4 inline-block rounded-full bg-brand-primary px-5 py-2 text-sm font-semibold text-white hover:bg-brand-dark">
                    Payer / renouveler mon adhésion
                </a>
            </div>

            <div class="rounded-2xl border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-brand-dark">Parrainage</h2>
                <p class="mt-2 text-gray-600">
                    Votre code : <strong class="text-brand-primary">{{ $user->referral_code }}</strong>
                </p>
                <p class="mt-1 text-gray-600">
                    Crédit disponible : <strong>{{ number_format((float) $availableCredit, 0, ',', ' ') }} XAF</strong>
                </p>
                <h3 class="mt-4 text-sm font-medium text-brand-dark">Vos filleuls</h3>
                @forelse ($referrals as $filleul)
                    <p class="text-sm text-gray-600">{{ $filleul->name }} — inscrit le {{ $filleul->created_at->format('d/m/Y') }}</p>
                @empty
                    <p class="text-sm text-gray-500">Aucun filleul inscrit pour l'instant.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-gray-200 p-6 md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Historique de dons</h2>
                @forelse ($donations as $don)
                    <p class="text-sm text-gray-600">
                        {{ $don->created_at->format('d/m/Y') }} — {{ number_format((float) $don->amount, 0, ',', ' ') }} {{ $don->currency }}
                        ({{ $don->status->label() }})
                    </p>
                @empty
                    <p class="text-sm text-gray-500">Aucun don associé à cette adresse email.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-gray-200 p-6 md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Profil</h2>
                <form method="POST" action="{{ route('member.profile.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nouveau mot de passe (optionnel)</label>
                        <input type="password" name="password" class="mt-1 w-full rounded-lg border-gray-300">
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Confirmer le nouveau mot de passe</label>
                        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Mot de passe actuel</label>
                        <input type="password" name="current_password" class="mt-1 w-full rounded-lg border-gray-300">
                        <p class="mt-1 text-sm text-gray-500">Requis uniquement si vous changez votre email ou votre mot de passe.</p>
                        @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                        Enregistrer
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
