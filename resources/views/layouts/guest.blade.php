<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? \App\Models\Setting::current()->site_name }}</title>
    <link rel="icon" href="{{ \App\Models\Setting::current()->getFirstMediaUrl('favicon') ?: asset('images/brand/fav.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-brand-dark antialiased">
    @include('partials.preloader')

    @php
        $setting = \App\Models\Setting::current();
        $logoUrl = $setting->getFirstMediaUrl('logo') ?: asset('images/brand/logo4.png');
        $stats = \App\Support\OrganizationStats::compute();
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Panneau de marque : compact sur mobile, plein écran à gauche sur desktop --}}
        <div class="relative flex shrink-0 flex-col justify-between overflow-hidden bg-brand-dark px-4 py-5 text-white sm:px-6 sm:py-8 lg:w-[42%] lg:px-12 lg:py-16">
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-48 w-48 rounded-full bg-brand-primary/20 sm:h-72 sm:w-72 lg:h-96 lg:w-96"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-16 -left-16 hidden h-56 w-56 rounded-full bg-brand-accent/10 lg:block"
                aria-hidden="true"
            ></div>

            <a href="{{ route('home') }}" class="relative flex items-center gap-2 sm:gap-3">
                <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}" class="h-8 w-auto brightness-0 invert sm:h-9">
                <span class="text-base font-semibold sm:text-lg">{{ $setting->site_name }}</span>
            </a>

            <div class="relative mt-4 sm:mt-8 lg:mt-0">
                <h1 class="text-xl font-bold leading-tight tracking-tight sm:text-2xl lg:text-4xl">
                    Rejoignez celles et ceux qui changent des vies.
                </h1>
                <p class="mt-2 max-w-sm text-xs text-white/70 sm:mt-3 sm:text-sm lg:text-base">
                    Chaque compte créé, chaque don, chaque parrainage aide directement les orphelinats que nous accompagnons au quotidien.
                </p>
            </div>

            <dl class="relative mt-10 hidden grid-cols-3 gap-6 border-t border-white/10 pt-8 lg:mt-16 lg:grid">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/60">Orphelinats accompagnés</dt>
                    <dd class="mt-1 text-3xl font-bold">{{ $stats['centers'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/60">Résidents accompagnés</dt>
                    <dd class="mt-1 text-3xl font-bold">{{ $stats['residents'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-white/60">Projets en cours</dt>
                    <dd class="mt-1 text-3xl font-bold">{{ $stats['ongoing_projects'] }}</dd>
                </div>
            </dl>
        </div>

        {{-- Panneau formulaire --}}
        <div class="flex flex-1 items-start justify-center px-4 py-8 sm:items-center sm:px-6 sm:py-12 lg:px-12">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-primary hover:text-brand-dark">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Retour au site
                </a>
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
