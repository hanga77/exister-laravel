@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Actualités</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Actualités &amp; annonces</h1>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="grid gap-6 md:grid-cols-3">
            @forelse ($posts as $post)
                <x-post-card :post="$post" />
            @empty
                <p class="text-gray-600">Aucune actualité publiée pour le moment.</p>
            @endforelse
        </div>
        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </section>
@endsection
