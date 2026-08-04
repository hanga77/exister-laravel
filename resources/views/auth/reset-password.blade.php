<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark">Réinitialiser le mot de passe</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                class="mt-1 w-full rounded-lg border-gray-300">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Nouveau mot de passe</label>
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
            Réinitialiser le mot de passe
        </button>
    </form>
</x-guest-layout>
