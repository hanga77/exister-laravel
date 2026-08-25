<div
    id="cookie-notice"
    class="fixed inset-x-0 bottom-0 z-50 hidden bg-brand-dark px-4 py-4 text-sm text-white shadow-lg md:flex md:items-center md:justify-between"
    style="display: none;"
>
    <p class="max-w-3xl">
        Ce site utilise uniquement un cookie de session nécessaire à son fonctionnement (connexion, panier de don).
        <a href="{{ route('privacy') }}" class="underline hover:text-brand-accent">En savoir plus</a>
    </p>
    <button
        type="button"
        id="cookie-notice-dismiss"
        class="mt-3 shrink-0 rounded-full bg-white px-5 py-2 text-sm font-semibold text-brand-dark transition hover:bg-brand-accent md:mt-0 md:ml-6"
    >
        J'ai compris
    </button>
</div>

<script>
    (function () {
        var notice = document.getElementById('cookie-notice');
        var dismissButton = document.getElementById('cookie-notice-dismiss');

        if (!notice || !dismissButton) {
            return;
        }

        if (document.cookie.indexOf('cookie_notice_dismissed=1') === -1) {
            notice.style.display = 'flex';
        }

        dismissButton.addEventListener('click', function () {
            document.cookie = 'cookie_notice_dismissed=1; max-age=31536000; path=/';
            notice.style.display = 'none';
        });
    })();
</script>
