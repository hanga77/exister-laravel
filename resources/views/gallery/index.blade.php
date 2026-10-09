@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">En images</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Galerie photos</h1>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="flex flex-wrap gap-2">
            @foreach ($centers as $centre)
                <a
                    href="{{ route('gallery.index', ['filtre' => $centre->slug]) }}"
                    class="rounded-full px-4 py-1.5 text-sm font-medium transition {{ $activeCenter && $activeCenter->is($centre) ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark hover:bg-brand-primary/10' }}"
                >
                    {{ $centre->name }}
                </a>
            @endforeach
            <a
                href="{{ route('gallery.index', ['filtre' => 'donateurs']) }}"
                class="rounded-full px-4 py-1.5 text-sm font-medium transition {{ $filtre === 'donateurs' ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark hover:bg-brand-primary/10' }}"
            >
                Galerie des donateurs
            </a>
        </div>

        @if ($filtre === 'donateurs')
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($donorImages as $photo)
                    <figure class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg">
                        <img loading="lazy" decoding="async" src="{{ $photo->getFirstMediaUrl('image') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $photo->caption }}" class="h-40 w-full object-cover transition group-hover:scale-105">
                        @if ($photo->caption)
                            <figcaption class="px-3 py-2 text-xs text-gray-600">{{ $photo->caption }}</figcaption>
                        @endif
                    </figure>
                @empty
                    <p class="text-gray-600">Aucune photo dans la galerie des donateurs pour le moment.</p>
                @endforelse
            </div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($media as $item)
                    <div class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg">
                        <img loading="lazy" decoding="async" src="{{ $item->getUrl() }}" alt="{{ $activeCenter?->name }}" class="h-40 w-full object-cover transition group-hover:scale-105">
                    </div>
                @empty
                    <p class="text-gray-600">Aucune photo pour ce centre pour le moment.</p>
                @endforelse

                @if ($activeCenter && \App\Support\VideoEmbed::isPlayable($activeCenter->video_url, $activeCenter->getFirstMediaUrl('video')))
                    <details class="group overflow-hidden rounded-2xl shadow-sm ring-1 ring-brand-soft transition hover:shadow-lg [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex h-40 w-full cursor-pointer list-none items-center justify-center bg-brand-dark text-3xl text-white">
                            <span aria-hidden="true">▶</span>
                        </summary>
                        <div class="p-3">
                            @include('partials.video-player', ['videoUrl' => $activeCenter->video_url, 'videoFileUrl' => $activeCenter->getFirstMediaUrl('video')])
                        </div>
                    </details>
                @endif
            </div>
        @endif
    </section>
@endsection
