@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Devenir bénévole</h1>
        <p class="mt-2 text-brand-dark/70">Rejoignez l'équipe de bénévoles d'Exister et participez à nos actions sur le terrain.</p>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('volunteer.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('full_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Pays</label>
                <input type="text" name="country" value="{{ old('country') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Ville</label>
                <input type="text" name="city" value="{{ old('city') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Motivation</label>
                <textarea name="motivation" rows="5" class="mt-1 w-full rounded-lg border-gray-300">{{ old('motivation') }}</textarea>
            </div>
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Envoyer ma candidature
            </button>
        </form>
    </section>
@endsection
