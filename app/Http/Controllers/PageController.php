<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\Seo;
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
            'title' => $page->title,
            'description' => Seo::description($page->body),
            'image' => $page->getFirstMediaUrl('hero') ?: Setting::current()->defaultPlaceholderUrl(),
        ]);
    }

    public function privacy(): View
    {
        $page = Page::where('slug', 'confidentialite')->firstOrFail();

        return view('pages.privacy', [
            'page' => $page,
            'title' => $page->title,
            'description' => Seo::description($page->body),
        ]);
    }

    public function activityReport(): View
    {
        return view('pages.activity-report', [
            'title' => "Rapport d'activités 2022–2025",
            'description' => "Actions menées par Exister de 2022 à 2025 dans les orphelinats de Yaoundé : enquêtes, travaux, budgets, défis et perspectives.",
        ]);
    }

    public function contactShow(): View
    {
        return view('pages.contact', [
            'title' => 'Contact',
            'description' => "Contactez l'équipe Exister pour toute question sur nos projets, un don ou un partenariat.",
        ]);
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
}
