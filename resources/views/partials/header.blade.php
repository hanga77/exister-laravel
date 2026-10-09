@php
    $setting = \App\Models\Setting::current();
    $logoUrl = $setting->getFirstMediaUrl('logo') ?: asset('images/brand/logo4.png');
@endphp
<header
    class="relative z-50 bg-white shadow-sm"
    x-data="{ open: false }"
    @keydown.escape.window="open = false"
>
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-3 py-3 sm:gap-3 sm:px-4 sm:py-4">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2 sm:gap-3">
            <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}" class="h-8 w-auto shrink-0 sm:h-9 md:h-10">
            <span class="truncate text-sm font-semibold text-brand-dark sm:text-base md:text-lg lg:hidden xl:inline">{{ $setting->site_name }}</span>
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden items-center gap-3.5 whitespace-nowrap text-sm font-medium text-brand-dark lg:flex xl:gap-5">
            <a href="{{ route('home') }}" class="hover:text-brand-primary">Accueil</a>
            <a href="{{ route('projects.index') }}" class="hover:text-brand-primary">Projets</a>
            <a href="{{ route('posts.index') }}" class="hover:text-brand-primary">Actualités</a>
            <a href="{{ route('events.index') }}" class="hover:text-brand-primary">Événements</a>
            <a href="{{ route('centers.index') }}" class="hover:text-brand-primary">Orphelinats</a>
            <a href="{{ route('gallery.index') }}" class="hover:text-brand-primary">Galerie</a>
            <a href="{{ route('about') }}" class="hover:text-brand-primary">À propos</a>
            <a href="{{ route('contact.show') }}" class="hover:text-brand-primary">Contact</a>
            @auth
                <div class="relative" x-data="{ compte: false }" @click.outside="compte = false" @keydown.escape="compte = false">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-brand-primary" @click="compte = !compte" :aria-expanded="compte" aria-haspopup="true">
                        Mon compte
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="compte" x-cloak x-transition class="absolute right-0 mt-3 w-48 rounded-xl bg-white py-2 shadow-lg ring-1 ring-brand-soft">
                        @if (auth()->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
                            <a href="{{ url('/admin') }}" class="block px-4 py-2 hover:bg-brand-soft hover:text-brand-primary">Administration</a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="block px-4 py-2 hover:bg-brand-soft hover:text-brand-primary">Mon espace membre</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left hover:bg-brand-soft hover:text-brand-primary">Déconnexion</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="hover:text-brand-primary">Connexion</a>
                <a href="{{ route('register') }}" class="hidden hover:text-brand-primary xl:inline">{{ "S'inscrire" }}</a>
            @endauth
        </nav>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
            <a
                href="{{ route('donate.show') }}"
                class="whitespace-nowrap rounded-full bg-brand-primary px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-brand-dark sm:px-4 sm:py-2 sm:text-sm"
            >
                Faire un don
            </a>

            {{-- Mobile / tablet menu button --}}
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-lg p-2 text-brand-dark hover:bg-brand-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary lg:hidden"
                @click="open = !open"
                :aria-expanded="open"
                aria-controls="mobile-menu"
                aria-label="Ouvrir le menu"
            >
                <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile / tablet panel --}}
    <div
        id="mobile-menu"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="border-t border-brand-soft bg-white lg:hidden"
        @click.outside="open = false"
    >
        <nav class="mx-auto flex max-w-6xl flex-col gap-0.5 px-3 py-3 text-sm font-medium text-brand-dark sm:px-4">
            <a href="{{ route('home') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Accueil</a>
            <a href="{{ route('projects.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Projets</a>
            <a href="{{ route('posts.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Actualités</a>
            <a href="{{ route('events.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Événements</a>
            <a href="{{ route('centers.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Orphelinats</a>
            <a href="{{ route('gallery.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Galerie</a>
            <a href="{{ route('about') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">À propos</a>
            <a href="{{ route('contact.show') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Contact</a>
            <div class="my-1 border-t border-brand-soft"></div>
            @auth
                @if (auth()->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
                    <a href="{{ url('/admin') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary">Administration</a>
                @endif
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Mon compte</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left hover:bg-brand-soft hover:text-brand-primary">Déconnexion</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">Connexion</a>
                <a href="{{ route('register') }}" class="rounded-lg px-3 py-2.5 hover:bg-brand-soft hover:text-brand-primary" @click="open = false">{{ "S'inscrire" }}</a>
            @endauth
        </nav>
    </div>
</header>
