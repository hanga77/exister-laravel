@props(['center'])

<a href="{{ route('centers.show', $center->slug) }}" class="group block overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
    <img loading="lazy" decoding="async" src="{{ $center->getFirstMediaUrl('gallery') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $center->name }}" class="h-48 w-full object-cover">
    <div class="p-5">
        <h3 class="text-lg font-semibold text-brand-dark">{{ $center->name }}</h3>
        <p class="mt-1 text-sm text-gray-600">{{ $center->city }}</p>
        @if ($center->residents_count)
            <p class="mt-2 text-sm font-semibold text-brand-primary">{{ $center->residents_count }} résidents accompagnés</p>
        @endif
    </div>
</a>
