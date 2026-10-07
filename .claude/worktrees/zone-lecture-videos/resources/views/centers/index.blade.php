@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Nos centres</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Nos orphelinats</h1>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="grid gap-6 md:grid-cols-3">
            @forelse ($centers as $centre)
                <x-center-card :center="$centre" />
            @empty
                <p class="text-gray-600">Aucun orphelinat référencé pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
