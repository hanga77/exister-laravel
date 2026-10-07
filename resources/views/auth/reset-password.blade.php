<x-guest-layout>
    <h1 class="text-2xl font-bold text-brand-dark sm:text-3xl">Réinitialiser le mot de passe</h1>
    <p class="mt-2 text-sm text-gray-600">Choisissez un nouveau mot de passe pour votre compte.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4 sm:mt-8 sm:space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-3 text-base text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
            <div>
                <label for="password" class="block text-sm font-medium text-brand-dark">Nouveau mot de passe</label>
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
            Réinitialiser le mot de passe
        </button>
    </form>
</x-guest-layout>
