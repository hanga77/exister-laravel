@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Qui nous sommes</p>
        <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">{{ $page->title }}</h1>
        <img src="{{ $page->getFirstMediaUrl('hero') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $page->title }}" class="mt-8 h-64 w-full rounded-2xl object-cover shadow-sm md:h-96">
        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$page->body" />
        </div>
    </section>

    @if ($team->isNotEmpty())
        <section class="bg-brand-soft py-16">
            <div class="mx-auto max-w-6xl px-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">L'équipe</p>
                <h2 class="mt-2 text-2xl font-bold text-brand-dark md:text-3xl">Notre équipe</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-4">
                    @foreach ($team as $membre)
                        <div class="rounded-2xl bg-white p-5 text-center shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
                            <img loading="lazy" decoding="async" src="{{ $membre->getFirstMediaUrl('photo') ?: \App\Models\Setting::current()->defaultAvatarUrl() }}" alt="{{ $membre->name }}" class="mx-auto h-24 w-24 rounded-full object-cover">
                            <p class="mt-3 font-semibold text-brand-dark">{{ $membre->name }}</p>
                            <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                            @if ($membre->is_leadership)
                                <span class="mt-2 inline-block rounded-full bg-brand-accent/30 px-2 py-0.5 text-xs font-semibold text-brand-dark">Responsable</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
