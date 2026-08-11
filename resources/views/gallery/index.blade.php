@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Galerie photos</h1>

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($centers as $centre)
                <a
                    href="{{ route('gallery.index', ['filtre' => $centre->slug]) }}"
                    class="rounded-full px-4 py-1 text-sm {{ $activeCenter && $activeCenter->is($centre) ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark' }}"
                >
                    {{ $centre->name }}
                </a>
            @endforeach
            <a
                href="{{ route('gallery.index', ['filtre' => 'donateurs']) }}"
                class="rounded-full px-4 py-1 text-sm {{ $filtre === 'donateurs' ? 'bg-brand-primary text-white' : 'bg-brand-soft text-brand-dark' }}"
            >
                Galerie des donateurs
            </a>
        </div>

        @if ($filtre === 'donateurs')
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($donorImages as $photo)
                    <figure>
                        <img src="{{ $photo->getFirstMediaUrl('image') ?: \App\Models\Setting::current()->defaultPlaceholderUrl() }}" alt="{{ $photo->caption }}" class="h-40 w-full rounded-lg object-cover">
                        @if ($photo->caption)
                            <figcaption class="mt-1 text-xs text-gray-600">{{ $photo->caption }}</figcaption>
                        @endif
                    </figure>
                @empty
                    <p class="text-gray-600">Aucune photo dans la galerie des donateurs pour le moment.</p>
                @endforelse
            </div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse ($media as $item)
                    <img src="{{ $item->getUrl() }}" alt="{{ $activeCenter?->name }}" class="h-40 w-full rounded-lg object-cover">
                @empty
                    <p class="text-gray-600">Aucune photo pour ce centre pour le moment.</p>
                @endforelse
            </div>
        @endif
    </section>
@endsection
