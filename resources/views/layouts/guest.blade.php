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

    <div class="lg:flex lg:min-h-screen">
        {{-- Panneau de marque : accroche + preuve d'impact réelle plutôt qu'un visuel décoratif --}}
        <div class="relative flex flex-col justify-between overflow-hidden bg-brand-dark px-6 py-8 text-white lg:w-[42%] lg:px-12 lg:py-16">
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-brand-primary/20 lg:h-96 lg:w-96"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-16 -left-16 h-56 w-56 rounded-full bg-brand-accent/10"
                aria-hidden="true"
            ></div>

            <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="{{ $setting->site_name }}" class="h-9 w-auto brightness-0 invert">
                <span class="text-lg font-semibold">{{ $setting->site_name }}</span>
            </a>

            <div class="relative mt-10 lg:mt-0">
                <h1 class="text-2xl font-bold leading-tight tracking-tight lg:text-4xl">
                    Rejoignez celles et ceux qui changent des vies.
                </h1>
                <p class="mt-3 max-w-sm text-sm text-white/70 lg:text-base">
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
        <div class="flex flex-1 items-center justify-center px-4 py-12 lg:px-12">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
