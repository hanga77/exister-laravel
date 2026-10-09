<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', [
            'reports' => Report::readable()->with('media')->latest()->get(),
            'title' => 'Rapports',
            'description' => "Rapports d'activités, bilans et présentations de l'association Exister, à lire en ligne.",
        ]);
    }

    public function show(Report $report): View
    {
        abort_unless(Report::readable()->whereKey($report->getKey())->exists(), 404);

        return view('reports.show', [
            'report' => $report,
            'title' => $report->title,
            'description' => $report->summary ?: "Rapport de l'association Exister, à lire en ligne.",
        ]);
    }
}
