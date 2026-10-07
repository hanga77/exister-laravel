<x-guest-layout>
    <h1 class="text-3xl font-bold text-brand-dark">Connexion</h1>
    <p class="mt-2 text-sm text-gray-600">Accédez à votre espace membre Exister.</p>

    @session('status')
        <p class="mt-4 text-sm font-medium text-green-600">{{ $value }}</p>
    @endsession

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-brand-dark">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-brand-dark">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition placeholder:text-gray-400 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember"
                class="rounded border-brand-soft text-brand-primary focus:ring-brand-primary/30">
            <label for="remember_me" class="text-sm text-gray-600">Se souvenir de moi</label>
        </div>

        <button type="submit"
            class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
            Se connecter
        </button>

        <div class="flex flex-col items-center gap-2 text-sm">
            <a href="{{ route('password.request') }}" class="text-brand-primary hover:underline">Mot de passe oublié ?</a>
            <p class="text-gray-600">
                Pas encore de compte ? <a href="{{ route('register') }}" class="font-medium text-brand-primary hover:underline">S'inscrire</a>
            </p>
        </div>
    </form>
</x-guest-layout>
