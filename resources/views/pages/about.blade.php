@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $page->title }}</h1>
        @if ($page->getFirstMediaUrl('hero'))
            <img src="{{ $page->getFirstMediaUrl('hero') }}" alt="{{ $page->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif
        <div class="prose prose-brand mt-6 max-w-none">
            {!! $page->body !!}
        </div>
    </section>

    @if ($team->isNotEmpty())
        <section class="bg-brand-soft py-12">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="text-2xl font-bold text-brand-dark">Notre équipe</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-4">
                    @foreach ($team as $membre)
                        <div class="rounded-xl bg-white p-4 text-center shadow-sm">
                            @if ($membre->getFirstMediaUrl('photo'))
                                <img src="{{ $membre->getFirstMediaUrl('photo') }}" alt="{{ $membre->name }}" class="mx-auto h-24 w-24 rounded-full object-cover">
                            @endif
                            <p class="mt-2 font-semibold text-brand-dark">{{ $membre->name }}</p>
                            <p class="text-sm text-gray-600">{{ $membre->role_title }}</p>
                            @if ($membre->is_leadership)
                                <span class="mt-1 inline-block rounded-full bg-brand-accent/30 px-2 py-0.5 text-xs font-semibold text-brand-dark">Responsable</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
