@extends('layouts.public')

@push('jsonld')
    @php
        $eventSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'description' => \App\Support\Seo::description($event->description),
            'location' => $event->location ? [
                '@type' => 'Place',
                'name' => $event->location,
            ] : null,
        ], fn ($value) => $value !== null);
    @endphp
    <script type="application/ld+json">{!! json_encode($eventSchema, JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-primary hover:underline">
            <span aria-hidden="true">&larr;</span> Retour aux événements
        </a>

        <h1 class="mt-4 text-3xl font-bold text-brand-dark md:text-4xl">{{ $event->title }}</h1>
        <p class="mt-2 text-sm font-medium text-brand-primary">
            {{ $event->starts_at->format('d/m/Y H:i') }}
            @if ($event->ends_at) — {{ $event->ends_at->format('d/m/Y H:i') }} @endif
        </p>
        @if ($event->location)
            <p class="text-sm text-gray-500">{{ $event->location }}</p>
        @endif

        <img src="{{ $event->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $event->title }}" class="mt-8 h-64 w-full rounded-2xl object-cover shadow-sm md:h-96">

        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$event->description" />
        </div>
    </section>
@endsection
