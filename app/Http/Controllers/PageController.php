<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $page = Page::where('slug', 'a-propos')->firstOrFail();

        $team = TeamMember::where('is_published', true)
            ->orderByDesc('is_leadership')
            ->orderBy('name')
            ->get();

        return view('pages.about', [
            'page' => $page,
            'team' => $team,
        ]);
    }

    public function contactShow(): View
    {
        return view('pages.contact');
    }

    public function contactStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? 'contact',
            'message' => $data['message'],
        ]);

        return redirect()->route('contact.show')->with('status', 'Votre message a bien été envoyé, nous vous répondrons rapidement.');
    }

    public function donate(): View
    {
        return view('pages.coming-soon', [
            'title' => 'Faire un don',
            'heading' => 'Le paiement en ligne arrive bientôt',
            'message' => 'En attendant la mise en ligne du paiement par mobile money et carte bancaire, vous pouvez nous contacter directement pour faire un don.',
        ]);
    }

    public function volunteer(): View
    {
        return view('pages.coming-soon', [
            'title' => 'Devenir bénévole',
            'heading' => 'Les candidatures en ligne arrivent bientôt',
            'message' => "En attendant l'ouverture du formulaire de candidature, contactez-nous directement pour rejoindre l'équipe de bénévoles.",
        ]);
    }
}
