@props(['project'])

<div class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-brand-soft transition hover:-translate-y-1 hover:shadow-lg">
    <img loading="lazy" decoding="async" src="{{ $project->getFirstMediaUrl('featured') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $project->title }}" class="h-48 w-full object-cover">
    <div class="p-5">
        <h3 class="text-lg font-semibold text-brand-dark">{{ $project->title }}</h3>
        <p class="mt-1 text-sm text-gray-600">{{ $project->subtitle }}</p>
        @if ((float) $project->goal_amount > 0)
            @php
                $pourcentage = min(100, (int) round(((float) $project->collectedAmount() / (float) $project->goal_amount) * 100));
            @endphp
            <div class="mt-4">
                <div class="h-1.5 w-full rounded-full bg-brand-soft">
                    <div class="h-1.5 rounded-full bg-brand-primary" style="width: {{ $pourcentage }}%"></div>
                </div>
                <p class="mt-1.5 text-xs text-gray-500">{{ $pourcentage }} % de l'objectif atteint</p>
            </div>
        @endif
        <a href="{{ route('projects.show', $project->slug) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-primary group-hover:underline">
            En savoir plus <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
</div>
