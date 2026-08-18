<x-mail::message>
# Confirmez votre inscription

Merci de votre intérêt pour l'actualité d'Exister ! Cliquez sur le bouton ci-dessous pour confirmer votre inscription à la newsletter.

<x-mail::button :url="route('newsletter.confirm', $subscriber->token)">
Confirmer mon inscription
</x-mail::button>

Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email.

{{ config('app.name') }}
</x-mail::message>
