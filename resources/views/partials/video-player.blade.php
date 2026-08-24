@php
    $embedUrl = \App\Support\VideoEmbed::embedUrl($videoUrl ?? null);
@endphp

@if ($embedUrl)
    <div class="relative mt-8 aspect-video overflow-hidden rounded-2xl shadow-sm">
        <iframe
            src="{{ $embedUrl }}"
            class="absolute inset-0 h-full w-full"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
        ></iframe>
    </div>
@elseif (! empty($videoFileUrl))
    <div class="mt-8 overflow-hidden rounded-2xl shadow-sm">
        <video controls class="w-full" src="{{ $videoFileUrl }}"></video>
    </div>
@endif
