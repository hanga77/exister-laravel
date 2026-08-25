@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-12">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Vos données</p>
        <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">{{ $page->title }}</h1>
        <div class="prose prose-brand mt-8 max-w-none">
            <x-safe-html :html="$page->body" />
        </div>
    </section>
@endsection
