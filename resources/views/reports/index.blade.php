@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Transparence</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Rapports</h1>
            <p class="mt-3 max-w-2xl text-gray-700">{{ "Nos rapports d'activités, bilans et présentations, à lire en ligne." }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <a href="{{ route('activity-report') }}" class="block rounded-2xl bg-brand-dark p-6 text-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg md:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">À lire en ligne</p>
            <p class="mt-2 text-2xl font-bold">{{ "Rapport d'activités 2022–2025" }}</p>
            <p class="mt-2 text-white/80">Enquêtes dans les orphelinats, travaux réalisés, budgets et défis.</p>
            <span class="mt-4 inline-block text-sm font-semibold text-brand-accent">Lire le rapport →</span>
        </a>

        <h2 class="mt-14 text-xl font-semibold text-brand-dark">Tous nos rapports</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($reports as $report)
                <a href="{{ route('reports.show', $report) }}" class="flex flex-col rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
                    @if ($report->period)
                        <span class="text-xs font-semibold uppercase tracking-widest text-brand-primary">{{ $report->period }}</span>
                    @endif
                    <p class="mt-3 font-semibold text-brand-dark">{{ $report->title }}</p>
                    @if ($report->summary)
                        <p class="mt-2 text-sm text-gray-600">{{ $report->summary }}</p>
                    @endif
                    <span class="mt-auto pt-4 text-sm font-semibold text-brand-primary">Lire le rapport →</span>
                </a>
            @empty
                <p class="text-gray-600">Aucun rapport disponible pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
