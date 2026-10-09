@props(['post'])

<div class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
    <img loading="lazy" decoding="async" src="{{ $post->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $post->title }}" class="h-48 w-full object-cover">
    <div class="p-5">
        <h3 class="text-lg font-semibold text-brand-dark">{{ $post->title }}</h3>
        <p class="mt-1 text-sm text-gray-600">{{ $post->excerpt }}</p>
        <a href="{{ route('posts.show', $post->slug) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-primary group-hover:underline">
            Lire la suite <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>
