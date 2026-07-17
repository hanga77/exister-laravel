@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Actualités & annonces</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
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
