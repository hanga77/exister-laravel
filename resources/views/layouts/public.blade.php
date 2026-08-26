<!DOCTYPE html>
<html lang="fr">
<head>
    @php
        $setting = \App\Models\Setting::current();
        $seoTitle = $title ?? $setting->site_name;
        // ($description ?? '') ?: ... traite aussi bien une description absente (null,
        // route qui n'en fournit pas) qu'une description vide (champ source optionnel
        // non rempli, ex: Post::excerpt) comme "pas de description" : ?? seul laisserait
        // passer une chaine vide et casserait le repli sur le tagline du site.
        $seoDescription = ($description ?? '') ?: ($setting->tagline ?: $setting->site_name);
        $seoImage = $image ?? ($setting->getFirstMediaUrl('logo') ?: asset('images/brand/fav.png'));
        $organizationSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NGO',
            'name' => $setting->site_name,
            'url' => url('/'),
            'logo' => $setting->getFirstMediaUrl('logo') ?: asset('images/brand/fav.png'),
            'email' => $setting->contact_email,
            'telephone' => $setting->contact_phone,
            'address' => $setting->address,
        ], fn ($value) => $value !== null && $value !== '');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <link rel="icon" href="{{ $setting->getFirstMediaUrl('favicon') ?: asset('images/brand/fav.png') }}">
    <script type="application/ld+json">{!! json_encode($organizationSchema, JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('jsonld')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-brand-dark antialiased">
    @include('partials.preloader')
    @include('partials.header')

    @session('status')
        <div class="mx-auto max-w-4xl px-4 pt-6">
            <p class="rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ $value }}</p>
        </div>
    @endsession

    <main>
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.cookie-notice')
</body>
</html>
