@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <a href="{{ route('posts.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-primary hover:underline">
            <span aria-hidden="true">&larr;</span> Retour aux actualités
        </a>

        <h1 class="mt-4 text-3xl font-bold text-brand-dark md:text-4xl">{{ $post->title }}</h1>
        @if ($post->published_at)
            <p class="mt-2 text-sm text-gray-500">{{ $post->published_at->format('d/m/Y') }}</p>
        @endif

        <img src="{{ $post->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $post->title }}" class="mt-8 h-64 w-full rounded-2xl object-cover shadow-sm md:h-96">

        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$post->body" />
        </div>

        @if ($post->getMedia('gallery')->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($post->getMedia('gallery') as $media)
                    <img loading="lazy" decoding="async" src="{{ $media->getUrl() }}" alt="{{ $post->title }}" class="h-40 w-full rounded-xl object-cover">
                @endforeach
            </div>
        @endif
    </section>
@endsection
