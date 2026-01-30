<?php

namespace App\Http\Controllers;

use App\Enums\ComicStatus;
use App\Models\Comic;
use Inertia\Inertia;
use Inertia\Response;

class ComicController extends Controller
{
    public function show(string $slug): Response
    {
        $comic = Comic::where('slug', $slug)
            ->where('status', ComicStatus::Published)
            ->firstOrFail();

        $prevComic = Comic::published()
            ->where('published_at', '<', $comic->published_at)
            ->first();

        $nextComic = Comic::published()
            ->where('published_at', '>', $comic->published_at)
            ->orderBy('published_at')
            ->first();

        return Inertia::render('Comic', [
            'comic' => $comic,
            'prevComic' => $prevComic,
            'nextComic' => $nextComic,
        ]);
    }

    public function archive(): Response
    {
        $comics = Comic::published()->paginate(12);

        return Inertia::render('Archive', [
            'comics' => $comics,
        ]);
    }
}
