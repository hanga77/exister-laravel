<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? \App\Models\Setting::current()->site_name }}</title>
    <link rel="icon" href="{{ \App\Models\Setting::current()->getFirstMediaUrl('favicon') ?: asset('images/brand/fav.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-soft font-sans text-brand-dark antialiased">
    @include('partials.preloader')
    @include('partials.header')

    <main class="mx-auto flex max-w-md flex-col px-4 py-16">
        <div class="rounded-2xl bg-white p-8 shadow-sm">
            {{ $slot }}
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
