@props(['event'])

<a href="{{ route('events.show', $event->slug) }}" class="group block overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
    <img loading="lazy" decoding="async" src="{{ $event->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $event->title }}" class="h-48 w-full object-cover">
    <div class="p-5">
        <p class="text-sm font-semibold text-brand-primary">{{ $event->starts_at->format('d/m/Y H:i') }}</p>
        <h3 class="mt-1 text-lg font-semibold text-brand-dark">{{ $event->title }}</h3>
        @if ($event->location)
            <p class="mt-1 text-sm text-gray-600">{{ $event->location }}</p>
        @endif
    </div>
</a>
