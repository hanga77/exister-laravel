<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('posts.index', [
            'posts' => Post::published()
                ->with('media')
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->paginate(12),
            'title' => 'Actualités',
            'description' => "Les dernières actualités et annonces de l'association Exister.",
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless(Post::published()->whereKey($post->id)->exists(), 404);

        return view('posts.show', [
            'post' => $post,
            'title' => $post->title,
            'description' => Seo::description($post->excerpt ?: $post->body),
            'image' => $post->getFirstMediaUrl('featured') ?: Setting::current()->defaultPlaceholderUrl(),
        ]);
    }
}
