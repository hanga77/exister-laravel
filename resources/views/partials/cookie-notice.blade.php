<div
    id="cookie-notice"
    class="fixed inset-x-0 bottom-0 z-50 flex flex-col gap-3 bg-brand-dark px-4 py-4 text-sm text-white shadow-lg md:flex-row md:items-center md:justify-between md:gap-6"
    style="display: none;"
    role="dialog"
    aria-label="Information cookies"
>
    <p class="max-w-3xl leading-relaxed">
        Ce site utilise uniquement un cookie de session nécessaire à son fonctionnement (connexion, panier de don).
        <a href="{{ route('privacy') }}" class="underline hover:text-brand-accent">En savoir plus</a>
    </p>
    <button
        type="button"
        id="cookie-notice-dismiss"
        class="w-full shrink-0 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-brand-dark transition hover:bg-brand-accent sm:w-auto"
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
            document.cookie = 'cookie_notice_dismissed=1; max-age=31536000; path=/; SameSite=Lax';
            notice.style.display = 'none';
        });
    })();
</script>
