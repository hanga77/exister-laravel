<x-mail::message>
{!! $campaign->body !!}

---

<x-mail::button :url="route('newsletter.unsubscribe', $subscriber->token)" color="gray">
Se désabonner
</x-mail::button>
</x-mail::message>
