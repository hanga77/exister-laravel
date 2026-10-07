@extends('layouts.public')

@section('content')
    @php $setting = \App\Models\Setting::current(); @endphp
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <h1 class="text-3xl font-bold text-brand-dark">{{ $heading }}</h1>
        <p class="mt-4 text-gray-600">{{ $message }}</p>
        <div class="mt-8 rounded-xl bg-brand-soft p-6 text-left">
            <p class="font-semibold text-brand-dark">Contactez-nous directement :</p>
            @if ($setting->contact_email)
                <p class="mt-2">{{ $setting->contact_email }}</p>
            @endif
            @if ($setting->contact_phone)
                <p>{{ $setting->contact_phone }}</p>
            @endif
        </div>
    </section>
@endsection
