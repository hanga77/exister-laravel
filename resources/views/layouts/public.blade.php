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
