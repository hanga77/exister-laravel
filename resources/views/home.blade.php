@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-16">
        <div class="mx-auto max-w-4xl px-4 text-center">
            <h1 class="text-3xl font-bold text-brand-dark md:text-5xl">
                Ensemble, offrons un avenir meilleur aux enfants orphelins
            </h1>
            <p class="mt-4 text-lg text-brand-dark/80">{{ $missionExcerpt }}</p>
            <div class="mt-8 flex justify-center gap-4">
                <a href="{{ route('donate.show') }}" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                    Faire un don
                </a>
                <a href="{{ route('volunteer') }}" class="rounded-full border border-brand-primary px-6 py-3 font-semibold text-brand-primary hover:bg-white">
                    Devenir bénévole
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="grid grid-cols-2 gap-6 text-center md:grid-cols-5">
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ number_format((float) $stats['funds_raised'], 0, ',', ' ') }} XAF</p>
                <p class="text-sm text-gray-600">Fonds collectés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['ongoing_projects'] }}</p>
                <p class="text-sm text-gray-600">Projets en cours</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['centers'] }}</p>
                <p class="text-sm text-gray-600">Orphelinats accompagnés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['residents'] }}</p>
                <p class="text-sm text-gray-600">Résidents accompagnés</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-brand-primary">{{ $stats['approved_volunteers'] }}</p>
                <p class="text-sm text-gray-600">Bénévoles actifs</p>
            </div>
        </div>
    </section>

    @if ($featuredProjects->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Projets en cours</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($featuredProjects as $project)
                    <x-project-card :project="$project" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($latestPosts->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Actualités récentes</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($latestPosts as $post)
                    <x-post-card :post="$post" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($leadership->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Notre équipe dirigeante</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-4">
                @foreach ($leadership as $membre)
                    <div class="text-center">
                        @if ($membre->getFirstMediaUrl('photo'))
                            <img src="{{ $membre->getFirstMediaUrl('photo') }}" alt="{{ $membre->name }}" class="mx-auto h-24 w-24 rounded-full object-cover">
                        @endif
                        <p class="mt-2 font-semibold text-brand-dark">{{ $membre->name }}</p>
                        <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="bg-brand-soft py-12">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="text-2xl font-bold text-brand-dark">Témoignages</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-3">
                    @foreach ($testimonials as $temoignage)
                        <blockquote class="rounded-xl bg-white p-4 shadow-sm">
                            <p class="text-sm italic text-gray-700">« {{ $temoignage->quote }} »</p>
                            <p class="mt-3 font-semibold text-brand-dark">{{ $temoignage->author_name }}</p>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($partners->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-12">
            <h2 class="text-2xl font-bold text-brand-dark">Nos partenaires</h2>
            <div class="mt-6 flex flex-wrap items-center gap-8">
                @foreach ($partners as $partenaire)
                    <div class="text-center">
                        @if ($partenaire->getFirstMediaUrl('logo'))
                            <img src="{{ $partenaire->getFirstMediaUrl('logo') }}" alt="{{ $partenaire->name }}" class="h-12 w-auto">
                        @else
                            <p class="font-semibold text-brand-dark">{{ $partenaire->name }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
