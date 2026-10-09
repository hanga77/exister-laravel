<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\Event;
use App\Models\Post;
use App\Models\Project;
use App\Models\Report;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = collect();

        foreach ([
            'home',
            'projects.index',
            'posts.index',
            'events.index',
            'centers.index',
            'gallery.index',
            'about',
            'reports.index',
            'activity-report',
            'contact.show',
            'donate.show',
            'volunteer',
            'privacy',
        ] as $routeName) {
            $urls->push(['loc' => route($routeName), 'lastmod' => null]);
        }

        foreach (Project::published()->get() as $project) {
            $urls->push(['loc' => route('projects.show', $project), 'lastmod' => $project->updated_at]);
        }

        foreach (Report::readable()->get() as $report) {
            $urls->push(['loc' => route('reports.show', $report), 'lastmod' => $report->updated_at]);
        }

        foreach (Post::published()->get() as $post) {
            $urls->push(['loc' => route('posts.show', $post), 'lastmod' => $post->updated_at]);
        }

        foreach (Event::all() as $event) {
            $urls->push(['loc' => route('events.show', $event), 'lastmod' => $event->updated_at]);
        }

        foreach (Center::all() as $center) {
            $urls->push(['loc' => route('centers.show', $center), 'lastmod' => $center->updated_at]);
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
