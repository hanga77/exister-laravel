@props(['project'])

<div class="rounded-xl border border-brand-soft bg-white p-4 shadow-sm">
    @if ($project->getFirstMediaUrl('featured'))
        <img src="{{ $project->getFirstMediaUrl('featured') }}" alt="{{ $project->title }}" class="mb-3 h-40 w-full rounded-lg object-cover">
    @endif
    <h3 class="text-lg font-semibold text-brand-dark">{{ $project->title }}</h3>
    <p class="mt-1 text-sm text-gray-600">{{ $project->subtitle }}</p>
    @if ((float) $project->goal_amount > 0)
        @php
            $pourcentage = min(100, (int) round(((float) $project->collectedAmount() / (float) $project->goal_amount) * 100));
        @endphp
        <div class="mt-3">
            <div class="h-2 w-full rounded-full bg-brand-soft">
                <div class="h-2 rounded-full bg-brand-primary" style="width: {{ $pourcentage }}%"></div>
            </div>
            <p class="mt-1 text-xs text-gray-500">{{ $pourcentage }} % de l'objectif atteint</p>
        </div>
    @endif
    <a href="{{ route('projects.show', $project->slug) }}" class="mt-3 inline-block text-sm font-semibold text-brand-primary hover:underline">
        En savoir plus
    </a>
</div>
