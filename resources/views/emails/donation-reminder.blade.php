<x-mail::message>
# Bonjour {{ $pledge->donor_name }},

C'est le moment de confirmer votre don mensuel de **{{ number_format((float) $pledge->amount, 0, ',', ' ') }} {{ $pledge->currency }}**.

<x-mail::button :url="$paymentLink">
Confirmer mon don ce mois-ci
</x-mail::button>

Merci pour votre soutien fidèle,<br>
{{ config('app.name') }}
</x-mail::message>
