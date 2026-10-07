<x-guest-layout>
    <h1 class="text-3xl font-bold text-brand-dark">Réinitialiser le mot de passe</h1>
    <p class="mt-2 text-sm text-gray-600">Choisissez un nouveau mot de passe pour votre compte.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-brand-dark">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit"
            class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
            Réinitialiser le mot de passe
        </button>
    </form>
</x-guest-layout>
