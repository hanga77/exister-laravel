@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-primary hover:underline">
            <span aria-hidden="true">&larr;</span> Retour aux projets
        </a>

        <h1 class="mt-4 text-3xl font-bold text-brand-dark md:text-4xl">{{ $project->title }}</h1>
        <p class="mt-2 text-lg text-gray-600">{{ $project->subtitle }}</p>

        <img src="{{ $project->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $project->title }}" class="mt-8 h-64 w-full rounded-2xl object-cover shadow-sm md:h-96">

        @if ((float) $project->goal_amount > 0)
            @php
                $pourcentage = min(100, (int) round(((float) $project->collectedAmount() / (float) $project->goal_amount) * 100));
            @endphp
            <div class="mt-8 rounded-2xl bg-brand-soft p-5">
                <div class="h-3 w-full rounded-full bg-white">
                    <div class="h-3 rounded-full bg-brand-primary" style="width: {{ $pourcentage }}%"></div>
                </div>
                <p class="mt-2 text-sm text-brand-dark">
                    {{ number_format((float) $project->collectedAmount(), 0, ',', ' ') }} {{ $project->currency }}
                    collectés sur {{ number_format((float) $project->goal_amount, 0, ',', ' ') }} {{ $project->currency }}
                    ({{ $pourcentage }} %)
                </p>
            </div>
        @endif

        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$project->description" />
        </div>

        @if ($project->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($project->getMedia('gallery') as $media)
                    <img loading="lazy" decoding="async" src="{{ $media->getUrl() }}" alt="{{ $project->title }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @include('partials.video-player', ['videoUrl' => $project->video_url, 'videoFileUrl' => $project->getFirstMediaUrl('video')])

        @if ($project->centers->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Orphelinats concernés</h2>
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($project->centers as $centre)
                        <li>
                            <a href="{{ route('centers.show', $centre->slug) }}" class="rounded-full bg-brand-soft px-4 py-1.5 text-sm font-medium text-brand-dark transition hover:bg-brand-primary hover:text-white">
                                {{ $centre->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($project->updates->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Mises à jour</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($project->updates as $update)
                        <div class="rounded-2xl border border-brand-soft p-5">
                            <p class="font-semibold text-brand-dark">{{ $update->title }}</p>
                            <p class="text-xs text-gray-500">{{ $update->published_at->format('d/m/Y') }}</p>
                            <div class="prose prose-sm mt-2 max-w-none"><x-safe-html :html="$update->body" /></div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
