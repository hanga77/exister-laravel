<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::orderBy('starts_at')->get();

        return view('events.index', [
            'upcoming' => $events->filter(fn (Event $event) => in_array($event->status, ['upcoming', 'ongoing'], true)),
            'past' => $events->filter(fn (Event $event) => $event->status === 'past')->sortByDesc('starts_at'),
            'title' => 'Événements',
            'description' => "Les événements à venir et passés organisés par l'association Exister.",
        ]);
    }

    public function show(Event $event): View
    {
        return view('events.show', [
            'event' => $event,
            'title' => $event->title,
            'description' => Seo::description($event->description),
            'image' => $event->getFirstMediaUrl('featured') ?: Setting::current()->defaultPlaceholderUrl(),
        ]);
    }
}
