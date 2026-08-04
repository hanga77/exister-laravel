<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Créer un compte</h1>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-brand-dark">Nom complet</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-brand-dark">Téléphone (optionnel)</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="referral_code" class="block text-sm font-medium text-brand-dark">Code de parrainage (optionnel)</label>
            <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code') }}"
                class="mt-1 w-full rounded-lg border-gray-300" placeholder="Ex. AB12CD34">
            @error('referral_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-brand-dark">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            S'inscrire
        </button>

        <p class="text-center text-sm text-gray-600">
            Déjà inscrit ? <a href="{{ route('login') }}" class="font-medium text-brand-primary hover:underline">Se connecter</a>
        </p>
    </form>
</x-guest-layout>
