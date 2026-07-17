@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $event->title }}</h1>
        <p class="mt-2 text-sm text-gray-500">
            {{ $event->starts_at->format('d/m/Y H:i') }}
            @if ($event->ends_at) — {{ $event->ends_at->format('d/m/Y H:i') }} @endif
        </p>
        @if ($event->location)
            <p class="text-sm text-gray-500">{{ $event->location }}</p>
        @endif

        @if ($event->getFirstMediaUrl('featured'))
            <img src="{{ $event->getFirstMediaUrl('featured') }}" alt="{{ $event->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $event->description !!}
        </div>
    </section>
@endsection
