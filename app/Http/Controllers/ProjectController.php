<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('projects.index', [
            'projects' => Project::published()->with('media')->latest('updated_at')->paginate(12),
            'title' => 'Nos projets',
            'description' => "Découvrez les projets d'Exister au service des orphelinats et foyers du Cameroun.",
        ]);
    }

    public function show(Project $project): View
    {
        abort_unless($project->is_published, 404);

        $project->load([
            'centers',
            'updates' => fn ($query) => $query
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->latest('published_at'),
        ]);

        return view('projects.show', [
            'project' => $project,
            'title' => $project->title,
            'description' => Seo::description($project->description),
            'image' => $project->getFirstMediaUrl('featured') ?: Setting::current()->defaultPlaceholderUrl(),
        ]);
    }
}
