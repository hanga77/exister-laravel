@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Contact</h1>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom</label>
                <input type="text" name="name" value="{{ old('name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
                <label class="block text-sm font-medium text-brand-dark">Sujet</label>
                <input type="text" name="subject" value="{{ old('subject') }}" class="mt-1 w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-brand-dark">Message</label>
                <textarea name="message" rows="5" class="mt-1 w-full rounded-lg border-gray-300">{{ old('message') }}</textarea>
                @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Envoyer
            </button>
        </form>
    </section>
@endsection
