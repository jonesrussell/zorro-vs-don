<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $latestComic = Comic::published()->first();

        $archive = Comic::published()
            ->when($latestComic, fn ($query) => $query->where('id', '!=', $latestComic->id))
            ->paginate(12);

        return Inertia::render('Home', [
            'latestComic' => $latestComic,
            'archive' => $archive,
        ]);
    }
}
