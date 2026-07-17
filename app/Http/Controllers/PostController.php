<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('posts.index', [
            'posts' => Post::published()
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->paginate(12),
        ]);
    }

    public function show(Post $post): View
    {
        abort_unless($post->published_at !== null && $post->published_at->isPast(), 404);

        return view('posts.show', ['post' => $post]);
    }
}
