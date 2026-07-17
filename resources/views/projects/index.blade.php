@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-12">
        <h1 class="text-3xl font-bold text-brand-dark">Nos projets</h1>
        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @forelse ($projects as $project)
                <x-project-card :project="$project" />
            @empty
                <p class="text-gray-600">Aucun projet publié pour le moment.</p>
            @endforelse
        </div>
        <div class="mt-8">
            {{ $projects->links() }}
        </div>
    </section>
@endsection
