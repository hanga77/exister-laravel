<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Models\Center;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\View\View;

class CenterController extends Controller
{
    public function index(): View
    {
        return view('centers.index', [
            'centers' => Center::with('media')->orderBy('name')->get(),
            'title' => 'Nos orphelinats',
            'description' => 'Les orphelinats et foyers accompagnés durablement par Exister au Cameroun.',
        ]);
    }

    public function show(Center $center): View
    {
        $center->load(['projects', 'activities' => fn ($query) => $query->with('media')->orderByDesc('date')]);

        return view('centers.show', [
            'center' => $center,
            'plannedActivities' => $center->activities->where('status', ActivityStatus::Planned),
            'completedActivities' => $center->activities->where('status', ActivityStatus::Completed),
            'title' => $center->name,
            'description' => Seo::description($center->description),
            'image' => $center->getFirstMediaUrl('gallery') ?: Setting::current()->defaultPlaceholderUrl(),
        ]);
    }
}
