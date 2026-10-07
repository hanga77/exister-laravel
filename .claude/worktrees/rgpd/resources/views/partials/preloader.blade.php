@php
    $loaderUrl = \App\Models\Setting::current()->getFirstMediaUrl('loader') ?: asset('images/brand/logo4.png');
@endphp
<div id="page-loader" class="fixed inset-0 z-50 flex items-center justify-center bg-white">
    <img src="{{ $loaderUrl }}" alt="Chargement" class="h-16 w-16 animate-pulse">
</div>
<script>
    window.addEventListener('load', function () {
        var loader = document.getElementById('page-loader');
        if (loader) {
            loader.remove();
        }
    });
</script>
