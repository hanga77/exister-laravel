@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Transparence</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Rapports</h1>
            <p class="mt-3 max-w-2xl text-gray-700">{{ "Nos rapports d'activités, bilans et présentations, à consulter et télécharger." }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <a href="{{ route('activity-report') }}" class="block rounded-2xl bg-brand-dark p-6 text-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg md:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">À lire en ligne</p>
            <p class="mt-2 text-2xl font-bold">{{ "Rapport d'activités 2022–2025" }}</p>
            <p class="mt-2 text-white/80">Enquêtes dans les orphelinats, travaux réalisés, budgets et défis.</p>
            <span class="mt-4 inline-block text-sm font-semibold text-brand-accent">Lire le rapport →</span>
        </a>

        <h2 class="mt-14 text-xl font-semibold text-brand-dark">Documents à télécharger</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-3">
            @forelse ($reports as $report)
                @php($document = $report->getFirstMedia('document'))
                <div class="flex flex-col rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft">
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-bold text-brand-primary">{{ strtoupper($document->extension) }}</span>
                        @if ($report->period)
                            <span class="text-xs text-gray-500">{{ $report->period }}</span>
                        @endif
                    </div>
                    <p class="mt-3 font-semibold text-brand-dark">{{ $report->title }}</p>
                    @if ($report->summary)
                        <p class="mt-2 text-sm text-gray-600">{{ $report->summary }}</p>
                    @endif
                    <a href="{{ $document->getUrl() }}" download="{{ $document->file_name }}" class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-brand-primary hover:text-brand-dark">
                        Télécharger <span class="font-normal text-gray-500">({{ $document->human_readable_size }})</span>
                    </a>
                </div>
            @empty
                <p class="text-gray-600">Aucun document disponible pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
