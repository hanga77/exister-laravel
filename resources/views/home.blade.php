@extends('layouts.public')

@section('content')
    <section class="bg-brand-dark py-16 text-white md:py-24">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">ONG · Cameroun</p>
            <h1 class="mt-3 max-w-3xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl md:text-6xl">
                Ensemble, offrons un avenir meilleur aux enfants orphelins
            </h1>
            <p class="mt-5 max-w-2xl text-base text-white/70 sm:text-lg">{{ $missionExcerpt }}</p>
            <div class="mt-8 flex flex-wrap gap-3 sm:gap-4">
                <a href="{{ route('donate.show') }}" class="rounded-full bg-brand-primary px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-brand-dark sm:px-6 sm:py-3 sm:text-base">
                    Faire un don
                </a>
                <a href="{{ route('volunteer') }}" class="rounded-full border border-white/30 px-5 py-2.5 text-sm font-semibold text-white transition hover:border-white hover:bg-white/10 sm:px-6 sm:py-3 sm:text-base">
                    Devenir bénévole
                </a>
            </div>

            {{-- Stats : 1 col mobile étroit, 2 cols, puis 3, puis 5 sur grand écran --}}
            <dl class="mt-14 grid grid-cols-2 gap-x-4 gap-y-8 border-t border-white/10 pt-10 sm:grid-cols-3 lg:grid-cols-5 lg:gap-x-6">
                <div class="col-span-2 sm:col-span-1">
                    <dt class="text-xs uppercase tracking-wide text-white/50">Fonds collectés</dt>
                    <dd class="mt-1 text-xl font-bold sm:text-2xl lg:text-3xl">{{ number_format((float) $stats['funds_raised'], 0, ',', ' ') }} <span class="text-base font-semibold text-white/70 lg:text-lg">XAF</span></dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/50">Projets en cours</dt>
                    <dd class="mt-1 text-xl font-bold sm:text-2xl lg:text-3xl">{{ $stats['ongoing_projects'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/50">Orphelinats accompagnés</dt>
                    <dd class="mt-1 text-xl font-bold sm:text-2xl lg:text-3xl">{{ $stats['centers'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/50">Résidents accompagnés</dt>
                    <dd class="mt-1 text-xl font-bold sm:text-2xl lg:text-3xl">{{ $stats['residents'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/50">Bénévoles actifs</dt>
                    <dd class="mt-1 text-xl font-bold sm:text-2xl lg:text-3xl">{{ $stats['approved_volunteers'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if ($featuredProjects->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-16">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">Nos actions</p>
            <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Projets en cours</h2>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                @foreach ($featuredProjects as $project)
                    <x-project-card :project="$project" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($latestPosts->isNotEmpty())
        <section class="border-t border-brand-soft">
            <div class="mx-auto max-w-6xl px-4 py-16">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">Sur le terrain</p>
                <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Actualités récentes</h2>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                    @foreach ($latestPosts as $post)
                        <x-post-card :post="$post" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($leadership->isNotEmpty())
        <section class="border-t border-brand-soft">
            <div class="mx-auto max-w-6xl px-4 py-16">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">Qui nous sommes</p>
                <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Notre équipe dirigeante</h2>
                <div class="mt-8 grid grid-cols-2 gap-6 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($leadership as $membre)
                        <div class="text-center">
                            <img src="{{ $membre->getFirstMediaUrl('photo') ?: \App\Models\Setting::current()->defaultAvatarUrl() }}" alt="{{ $membre->name }}" class="mx-auto h-20 w-20 rounded-full object-cover sm:h-24 sm:w-24">
                            <p class="mt-3 font-semibold text-brand-dark">{{ $membre->name }}</p>
                            <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($testimonials->isNotEmpty())
        <section class="bg-brand-soft py-16">
            <div class="mx-auto max-w-6xl px-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Ils en parlent</p>
                <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Témoignages</h2>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                    @foreach ($testimonials as $temoignage)
                        <blockquote class="rounded-xl bg-white p-5 shadow-sm">
                            <p class="text-sm italic text-gray-700">« {{ $temoignage->quote }} »</p>
                            <p class="mt-4 font-semibold text-brand-dark">{{ $temoignage->author_name }}</p>
                        </blockquote>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($partners->isNotEmpty())
        <section class="border-t border-brand-soft">
            <div class="mx-auto max-w-6xl px-4 py-16">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-accent">Ils nous soutiennent</p>
                <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Nos partenaires</h2>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-8 sm:justify-start sm:gap-10">
                    @foreach ($partners as $partenaire)
                        <div class="text-center">
                            @if ($partenaire->getFirstMediaUrl('logo'))
                                <img src="{{ $partenaire->getFirstMediaUrl('logo') }}" alt="{{ $partenaire->name }}" class="h-12 w-auto grayscale transition hover:grayscale-0">
                            @else
                                <p class="font-semibold text-brand-dark">{{ $partenaire->name }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
