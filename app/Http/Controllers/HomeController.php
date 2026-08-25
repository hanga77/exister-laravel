<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\OrganizationStats;
use App\Support\Seo;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $about = Page::where('slug', 'a-propos')->first();
        $missionExcerpt = $about ? $this->firstParagraph($about->body) : '';

        return view('home', [
            'stats' => OrganizationStats::compute(),
            'missionExcerpt' => $missionExcerpt,
            'description' => Seo::description($missionExcerpt) ?: null,
            'featuredProjects' => Project::published()
                ->where('status', ProjectStatus::Ongoing)
                ->latest('updated_at')
                ->limit(3)
                ->get(),
            'latestPosts' => Post::published()->latest('published_at')->limit(3)->get(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->limit(3)->get(),
            'partners' => Partner::where('is_published', true)->get(),
            'leadership' => TeamMember::where('is_leadership', true)->where('is_published', true)->get(),
        ]);
    }

    private function firstParagraph(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        if (preg_match('/<p[^>]*>(.*?)<\/p>/s', $html, $matches) === 1) {
            return trim(strip_tags($matches[1]));
        }

        return trim(strip_tags($html));
    }
}
