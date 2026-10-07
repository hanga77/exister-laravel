<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark sm:text-3xl">Mot de passe oublié</h1>
    <p class="mt-2 text-sm text-gray-600">
        Indiquez votre email, nous vous enverrons un lien pour réinitialiser votre mot de passe.
    </p>

    @session('status')
        <p class="mt-4 text-sm font-medium text-green-600">{{ $value }}</p>
    @endsession

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4 sm:mt-8 sm:space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
            class="w-full rounded-full bg-brand-primary px-6 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
            Envoyer le lien de réinitialisation
        </button>

        <p class="pt-1 text-center text-sm text-gray-600">
            <a href="{{ route('login') }}" class="font-medium text-brand-primary hover:underline">Retour à la connexion</a>
        </p>
    </form>
</x-guest-layout>
