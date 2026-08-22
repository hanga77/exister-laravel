@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Agenda</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Événements</h1>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <h2 class="text-xl font-semibold text-brand-dark">À venir</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($upcoming as $event)
                <x-event-card :event="$event" />
            @empty
                <p class="text-gray-600">Aucun événement à venir pour le moment.</p>
            @endforelse
        </div>

        <h2 class="mt-14 text-xl font-semibold text-brand-dark">Passés</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($past as $event)
                <x-event-card :event="$event" />
            @empty
                <p class="text-gray-600">Aucun événement passé.</p>
            @endforelse
        </div>
    </section>
@endsection
