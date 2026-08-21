<x-guest-layout>
    <h1 class="text-3xl font-bold text-brand-dark">Vérifiez votre email</h1>
    <p class="mt-2 text-sm text-gray-600">
        Merci de votre inscription ! Avant de continuer, merci de cliquer sur le lien que nous venons de vous envoyer par email.
        Si vous ne l'avez pas reçu, nous pouvons vous en renvoyer un.
    </p>

    @session('status')
        @if (session('status') === 'verification-link-sent')
            <p class="mt-4 text-sm font-medium text-green-600">
                Un nouveau lien de vérification a été envoyé à l'adresse fournie lors de l'inscription.
            </p>
        @endif
    @endsession

    <div class="mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2 sm:w-auto">
                Renvoyer l'email de vérification
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-gray-600 hover:underline">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
