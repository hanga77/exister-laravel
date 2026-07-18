@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <a href="{{ route('posts.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand-primary hover:underline">
            &larr; Retour aux actualités
        </a>

        <h1 class="mt-4 text-3xl font-bold text-brand-dark">{{ $post->title }}</h1>
        @if ($post->published_at)
            <p class="mt-2 text-sm text-gray-500">{{ $post->published_at->format('d/m/Y') }}</p>
        @endif

        @if ($post->getFirstMediaUrl('featured'))
            <img src="{{ $post->getFirstMediaUrl('featured') }}" alt="{{ $post->title }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        <div class="prose prose-brand mt-6 max-w-none">
            {!! $post->body !!}
        </div>

        @if ($post->getMedia('gallery')->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3">
                @foreach ($post->getMedia('gallery') as $media)
                    <img src="{{ $media->getUrl() }}" alt="{{ $post->title }}" class="h-40 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif
    </section>
@endsection
