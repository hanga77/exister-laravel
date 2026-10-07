@extends('layouts.public')

@section('content')
    @php
        $setting = \App\Models\Setting::current();
    @endphp

    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Nous écrire</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Contact</h1>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12">
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
            <div>
                <p class="text-gray-600">
                    Une question, un projet à soutenir, une envie de nous rejoindre ? Écrivez-nous, nous vous répondrons rapidement.
                </p>

                <dl class="mt-8 space-y-6">
                    @if ($setting->contact_email)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">Email</dt>
                            <dd class="mt-1 font-semibold text-brand-dark">{{ $setting->contact_email }}</dd>
                        </div>
                    @endif
                    @if ($setting->contact_phone)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">Téléphone</dt>
                            <dd class="mt-1 font-semibold text-brand-dark">{{ $setting->contact_phone }}</dd>
                        </div>
                    @endif
                    @if ($setting->address)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">Adresse</dt>
                            <dd class="mt-1 font-semibold text-brand-dark">{{ $setting->address }}</dd>
                        </div>
                    @endif
                    @if ($setting->facebook_url)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">Réseaux</dt>
                            <dd class="mt-1">
                                <a href="{{ $setting->facebook_url }}" target="_blank" rel="noopener" class="font-semibold text-brand-primary hover:underline">Facebook</a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-brand-soft md:p-8">
                @if (session('status'))
                    <div class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Nom</label>
                        <input type="text" name="name" value="{{ old('name') }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Sujet</label>
                        <input type="text" name="subject" value="{{ old('subject') }}"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-dark">Message</label>
                        <textarea name="message" rows="5"
                            class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit"
                        class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2 sm:w-auto">
                        Envoyer
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
