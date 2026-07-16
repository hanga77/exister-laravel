@php
    $setting = \App\Models\Setting::current();
@endphp
<footer class="bg-brand-dark text-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
        <div>
            <p class="text-lg font-semibold">{{ $setting->site_name }}</p>
            @if ($setting->tagline)
                <p class="mt-2 text-sm text-white/80">{{ $setting->tagline }}</p>
            @endif
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">Contact</p>
            @if ($setting->contact_email)
                <p class="mt-2">{{ $setting->contact_email }}</p>
            @endif
            @if ($setting->contact_phone)
                <p>{{ $setting->contact_phone }}</p>
            @endif
            @if ($setting->address)
                <p>{{ $setting->address }}</p>
            @endif
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">Liens rapides</p>
            <ul class="mt-2 space-y-1">
                <li><a href="{{ route('projects.index') }}" class="hover:text-white">Projets</a></li>
                <li><a href="{{ route('volunteer') }}" class="hover:text-white">Devenir bénévole</a></li>
                @if ($setting->facebook_url)
                    <li><a href="{{ $setting->facebook_url }}" class="hover:text-white" target="_blank" rel="noopener">Facebook</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/60">
        &copy; {{ now()->year }} {{ $setting->site_name }}. Tous droits réservés.
    </div>
</footer>
