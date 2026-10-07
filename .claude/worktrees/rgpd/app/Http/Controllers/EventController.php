<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::orderBy('starts_at')->get();

        return view('events.index', [
            'upcoming' => $events->filter(fn (Event $event) => in_array($event->status, ['upcoming', 'ongoing'], true)),
            'past' => $events->filter(fn (Event $event) => $event->status === 'past')->sortByDesc('starts_at'),
        ]);
    }

    public function show(Event $event): View
    {
        return view('events.show', ['event' => $event]);
    }
}
