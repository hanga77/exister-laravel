@props(['html'])

{!! \Stevebauman\Purify\Facades\Purify::clean($html ?? '') !!}
