<?php

namespace App\Http\Controllers;

use App\Models\Volunteer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('pages.volunteer', [
            'title' => 'Devenir bénévole',
            'description' => "Rejoignez Exister comme bénévole et participez à nos actions auprès des orphelinats du Cameroun.",
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'motivation' => ['nullable', 'string'],
        ]);

        Volunteer::create($data);

        return redirect()->route('volunteer')->with('status', 'Votre candidature a bien été envoyée, merci pour votre engagement !');
    }
}
