@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <a href="{{ route('centers.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-primary hover:underline">
            <span aria-hidden="true">&larr;</span> Retour aux orphelinats
        </a>

        <h1 class="mt-4 text-3xl font-bold text-brand-dark md:text-4xl">{{ $center->name }}</h1>
        <p class="mt-2 text-gray-600">{{ $center->city }}</p>
        @if ($center->residents_count)
            <p class="mt-1 font-semibold text-brand-primary">{{ $center->residents_count }} résidents accompagnés</p>
        @endif

        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$center->description" />
        </div>

        @if ($center->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($center->getMedia('gallery') as $media)
                    <img loading="lazy" decoding="async" src="{{ $media->getUrl() }}" alt="{{ $center->name }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif

        @include('partials.video-player', ['videoUrl' => $center->video_url, 'videoFileUrl' => $center->getFirstMediaUrl('video')])

        @if ($center->manager_name || $center->getFirstMediaUrl('manager_photo'))
            <div class="mt-8 flex items-center gap-4 rounded-2xl bg-brand-soft p-5">
                <img loading="lazy" decoding="async" src="{{ $center->getFirstMediaUrl('manager_photo') ?: \App\Models\Setting::current()->defaultAvatarUrl() }}" alt="{{ $center->manager_name }}" class="h-16 w-16 rounded-full object-cover">
                <div>
                    <p class="text-xs text-gray-500">Responsable du centre</p>
                    <p class="font-semibold text-brand-dark">{{ $center->manager_name }}</p>
                </div>
            </div>
        @endif

        @if ($center->projects->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Projets menés sur ce centre</h2>
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($center->projects as $projet)
                        <li>
                            <a href="{{ route('projects.show', $projet->slug) }}" class="rounded-full bg-brand-soft px-4 py-1.5 text-sm font-medium text-brand-dark transition hover:bg-brand-primary hover:text-white">
                                {{ $projet->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($plannedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités à mener</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($plannedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                            @if (\App\Support\VideoEmbed::isPlayable($activite->video_url, $activite->getFirstMediaUrl('video')))
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm font-medium text-brand-primary">▶ Voir la vidéo</summary>
                                    @include('partials.video-player', ['videoUrl' => $activite->video_url, 'videoFileUrl' => $activite->getFirstMediaUrl('video')])
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($completedActivities->isNotEmpty())
            <div class="mt-10 border-t border-brand-soft pt-8">
                <h2 class="text-xl font-semibold text-brand-dark">Activités menées</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($completedActivities as $activite)
                        <li class="rounded-2xl border border-brand-soft p-4">
                            <p class="font-semibold text-brand-dark">{{ $activite->title }}</p>
                            @if ($activite->date)
                                <p class="text-xs text-gray-500">{{ $activite->date->format('d/m/Y') }}</p>
                            @endif
                            @if (\App\Support\VideoEmbed::isPlayable($activite->video_url, $activite->getFirstMediaUrl('video')))
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm font-medium text-brand-primary">▶ Voir la vidéo</summary>
                                    @include('partials.video-player', ['videoUrl' => $activite->video_url, 'videoFileUrl' => $activite->getFirstMediaUrl('video')])
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
@endsection
