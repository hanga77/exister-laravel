<x-mail::message>
# Merci pour votre adhésion, {{ $membership->user->name }} !

Votre cotisation de **{{ number_format((float) $membership->amount, 0, ',', ' ') }} {{ $membership->currency }}** a bien été reçue.

Votre adhésion est active jusqu'au **{{ $membership->expires_at->format('d/m/Y') }}**.

Merci pour votre engagement,<br>
{{ config('app.name') }}
</x-mail::message>
