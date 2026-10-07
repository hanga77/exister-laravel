@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-4xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Espace membre</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Mon compte</h1>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-12">
        @session('status')
            <p class="mb-8 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ $value }}</p>
        @endsession

        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft">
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
                <a href="{{ route('membership.pay.show') }}" class="mt-4 inline-block rounded-full bg-brand-primary px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-dark">
                    Payer / renouveler mon adhésion
                </a>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft">
                <h2 class="text-lg font-semibold text-brand-dark">Parrainage</h2>
                <p class="mt-2 text-gray-600">
                    Votre code : <strong class="text-brand-primary">{{ $user->referral_code }}</strong>
                </p>
                <p class="mt-1 text-gray-600">
                    Crédit disponible : <strong>{{ number_format((float) $availableCredit, 0, ',', ' ') }} XAF</strong>
                </p>
                <h3 class="mt-4 text-sm font-medium text-brand-dark">Vos filleuls</h3>
                @forelse ($referrals as $filleul)
                    <p class="mt-1 text-sm text-gray-600">{{ $filleul->name }} — inscrit le {{ $filleul->created_at->format('d/m/Y') }}</p>
                @empty
                    <p class="mt-1 text-sm text-gray-500">Aucun filleul inscrit pour l'instant.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Historique de dons</h2>
                @forelse ($donations as $don)
                    <p class="mt-1 text-sm text-gray-600">
                        {{ $don->created_at->format('d/m/Y') }} — {{ number_format((float) $don->amount, 0, ',', ' ') }} {{ $don->currency }}
                        ({{ $don->status->label() }})
                    </p>
                @empty
                    <p class="mt-1 text-sm text-gray-500">Aucun don associé à cette adresse email.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Mes données</h2>
                <p class="mt-2 text-gray-600">Téléchargez une copie de vos données personnelles à tout moment.</p>
                <a href="{{ route('member.export') }}" class="mt-4 inline-block rounded-full border border-brand-primary px-5 py-2 text-sm font-semibold text-brand-primary transition hover:bg-brand-primary hover:text-white">
                    Télécharger mes données
                </a>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft md:col-span-2">
                <h2 class="text-lg font-semibold text-brand-dark">Profil</h2>
                <form method="POST" action="{{ route('member.profile.update') }}" class="mt-4 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nouveau mot de passe (optionnel)</label>
                        <input type="password" name="password"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Confirmer le nouveau mot de passe</label>
                        <input type="password" name="password_confirmation"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Mot de passe actuel</label>
                        <input type="password" name="current_password"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        <p class="mt-1 text-sm text-gray-500">Requis uniquement si vous changez votre email ou votre mot de passe.</p>
                        @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                        class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
                        Enregistrer
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-red-200 bg-red-50 p-6 md:col-span-2">
                <h2 class="text-lg font-semibold text-red-700">Zone dangereuse</h2>
                <p class="mt-2 text-sm text-red-700">La suppression de votre compte est définitive. Votre historique de dons et de candidature bénévole sera anonymisé mais conservé à des fins comptables.</p>
                <form method="POST" action="{{ route('member.destroy') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')
                    <div>
                        <label class="block text-sm font-medium text-red-700">Mot de passe</label>
                        <input type="password" name="password"
                            class="mt-1.5 w-full rounded-xl border border-red-300 bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/20">
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-2 text-sm text-red-700">
                        <input type="checkbox" required class="mt-1">
                        Je comprends que cette action est définitive et anonymisera mon historique de dons et de candidature bénévole.
                    </label>
                    <button type="submit"
                        class="rounded-full bg-red-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:ring-offset-2">
                        Supprimer définitivement mon compte
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
