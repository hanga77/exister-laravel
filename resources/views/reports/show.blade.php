@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-4xl px-4">
            <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-brand-primary hover:text-brand-dark">← Tous les rapports</a>
            <h1 class="mt-3 text-3xl font-bold text-brand-dark md:text-4xl">{{ $report->title }}</h1>
            @if ($report->period)
                <p class="mt-2 text-sm text-gray-600">{{ $report->period }}</p>
            @endif
            @if ($report->summary)
                <p class="mt-3 max-w-2xl text-gray-700">{{ $report->summary }}</p>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-10">
        <div data-pdf-viewer data-src="{{ $report->getFirstMediaUrl('document') }}">
            <p data-pdf-status class="text-sm text-gray-600">Chargement du rapport…</p>
            <div data-pdf-pages class="mt-4 space-y-4"></div>
        </div>
    </section>

    @vite('resources/js/pdf-viewer.js')
@endsection
