@props(['post'])

<div class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm">
    @if ($post->getFirstMediaUrl('featured'))
        <img src="{{ $post->getFirstMediaUrl('featured') }}" alt="{{ $post->title }}" class="mb-3 h-40 w-full rounded-lg object-cover">
    @endif
    <h3 class="text-lg font-semibold text-brand-dark">{{ $post->title }}</h3>
    <p class="mt-1 text-sm text-gray-600">{{ $post->excerpt }}</p>
    <a href="{{ route('posts.show', $post->slug) }}" class="mt-3 inline-block text-sm font-semibold text-brand-primary hover:underline">
        Lire la suite
    </a>
</div>
