<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Mot de passe oublié</h1>
    <p class="mt-2 text-sm text-gray-600">
        Indiquez votre email, nous vous enverrons un lien pour réinitialiser votre mot de passe.
    </p>

    @session('status')
        <p class="mt-4 text-sm font-medium text-green-600">{{ $value }}</p>
    @endsession

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
            Envoyer le lien de réinitialisation
        </button>
    </form>
</x-guest-layout>
