<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $reports = Report::published()
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'document'))
            ->with('media')
            ->latest()
            ->get();

        return view('reports.index', [
            'reports' => $reports,
            'title' => 'Rapports',
            'description' => "Rapports d'activités, financiers et présentations de l'association Exister, à télécharger.",
        ]);
    }
}
