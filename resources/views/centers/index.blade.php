@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Nos orphelinats</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @forelse ($centers as $centre)
                <a href="{{ route('centers.show', $centre->slug) }}" class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm hover:shadow-md">
                    @if ($centre->getFirstMediaUrl('gallery'))
                        <img src="{{ $centre->getFirstMediaUrl('gallery') }}" alt="{{ $centre->name }}" class="mb-3 h-40 w-full rounded-lg object-cover">
                    @endif
                    <p class="font-semibold text-brand-dark">{{ $centre->name }}</p>
                    <p class="text-sm text-gray-600">{{ $centre->city }}</p>
                    @if ($centre->residents_count)
                        <p class="mt-2 text-sm text-brand-primary">{{ $centre->residents_count }} résidents accompagnés</p>
                    @endif
                </a>
            @empty
                <p class="text-gray-600">Aucun orphelinat référencé pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
