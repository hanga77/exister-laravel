<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email', 'max:255'],
        ]);

        $subscriber = NewsletterSubscriber::where('email', $data['email'])->first();

        if ($subscriber && is_null($subscriber->unsubscribed_at)) {
            return back()->with('newsletter_status', 'Vous êtes déjà inscrit·e à la newsletter.');
        }

        if ($subscriber) {
            // Réabonnement après désabonnement : on régénère le token (l'ancien lien de
            // désabonnement ne doit plus s'appliquer à ce nouveau cycle) et on redemande
            // confirmation, pour rester cohérent avec le principe du double opt-in.
            $subscriber->update([
                'token' => Str::random(64),
                'unsubscribed_at' => null,
                'confirmed_at' => null,
            ]);
        } else {
            $subscriber = NewsletterSubscriber::create([
                'email' => $data['email'],
                'token' => Str::random(64),
            ]);
        }

        Mail::to($subscriber->email)->send(new NewsletterConfirmation($subscriber));

        return back()->with('newsletter_status', 'Vérifiez votre boîte mail pour confirmer votre inscription à la newsletter.');
    }

    public function confirm(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        if (is_null($subscriber->confirmed_at)) {
            $subscriber->update(['confirmed_at' => now()]);
        }

        return view('pages.newsletter-confirmed');
    }

    public function unsubscribe(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        $subscriber->update(['unsubscribed_at' => now()]);

        return view('pages.newsletter-unsubscribed');
    }
}
