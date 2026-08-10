@php
    $setting = \App\Models\Setting::current();
    $logoUrl = $setting->getFirstMediaUrl('logo') ?: asset('images/brand/logo4.png');
@endphp
<header class="bg-white shadow-sm">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}" class="h-10 w-auto">
            <span class="text-lg font-semibold text-brand-dark">{{ $setting->site_name }}</span>
        </a>
        <nav class="hidden items-center gap-6 text-sm font-medium text-brand-dark md:flex">
            <a href="{{ route('home') }}" class="hover:text-brand-primary">Accueil</a>
            <a href="{{ route('projects.index') }}" class="hover:text-brand-primary">Projets</a>
            <a href="{{ route('posts.index') }}" class="hover:text-brand-primary">Actualités</a>
            <a href="{{ route('events.index') }}" class="hover:text-brand-primary">Événements</a>
            <a href="{{ route('centers.index') }}" class="hover:text-brand-primary">Orphelinats</a>
            <a href="{{ route('gallery.index') }}" class="hover:text-brand-primary">Galerie</a>
            <a href="{{ route('about') }}" class="hover:text-brand-primary">À propos</a>
            <a href="{{ route('contact.show') }}" class="hover:text-brand-primary">Contact</a>
            @auth
                <a href="{{ route('dashboard') }}" class="hover:text-brand-primary">Mon compte</a>
            @else
                <a href="{{ route('login') }}" class="hover:text-brand-primary">Connexion</a>
                <a href="{{ route('register') }}" class="hover:text-brand-primary">{{ "S'inscrire" }}</a>
            @endauth
        </nav>
        <a
            href="{{ route('donate.show') }}"
            class="rounded-full bg-brand-primary px-5 py-2 text-sm font-semibold text-white hover:bg-brand-dark"
        >
            Faire un don
        </a>
    </div>
</header>
