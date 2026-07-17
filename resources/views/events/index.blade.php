@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Événements</h1>

        <h2 class="mt-8 text-xl font-semibold text-brand-dark">À venir</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($upcoming as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    <p class="font-semibold text-brand-dark">{{ $event->title }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $event->starts_at->format('d/m/Y H:i') }}</p>
                    <p class="text-sm text-gray-600">{{ $event->location }}</p>
                </a>
            @empty
                <p class="text-gray-600">Aucun événement à venir pour le moment.</p>
            @endforelse
        </div>

        <h2 class="mt-12 text-xl font-semibold text-brand-dark">Passés</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($past as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    <p class="font-semibold text-brand-dark">{{ $event->title }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $event->starts_at->format('d/m/Y') }}</p>
                </a>
            @empty
                <p class="text-gray-600">Aucun événement passé.</p>
            @endforelse
        </div>
    </section>
@endsection
