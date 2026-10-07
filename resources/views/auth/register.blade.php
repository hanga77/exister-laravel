<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark sm:text-3xl">Créer un compte</h1>
    <p class="mt-2 text-sm text-gray-600">Rejoignez la communauté Exister en quelques instants.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4 sm:mt-8 sm:space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-brand-dark">Nom complet</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
            <div>
                <label for="phone" class="block text-sm font-medium text-brand-dark">Téléphone <span class="font-normal text-gray-400">(optionnel)</span></label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="referral_code" class="block text-sm font-medium text-brand-dark">Code parrain <span class="font-normal text-gray-400">(optionnel)</span></label>
                <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code') }}"
                    placeholder="Ex. AB12CD34"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('referral_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
            <div>
                <label for="password" class="block text-sm font-medium text-brand-dark">Mot de passe</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-brand-dark">Confirmer</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit"
            class="w-full rounded-full bg-brand-primary px-6 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
            S'inscrire
        </button>

        <p class="pt-1 text-center text-sm text-gray-600">
            Déjà inscrit ? <a href="{{ route('login') }}" class="font-medium text-brand-primary hover:underline">Se connecter</a>
        </p>
    </form>
</x-guest-layout>
