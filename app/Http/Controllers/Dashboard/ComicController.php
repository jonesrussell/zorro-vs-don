<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreComicRequest;
use App\Models\Comic;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ComicController extends Controller
{
    public function index(): Response
    {
        $comics = Comic::query()
            ->latest()
            ->paginate(15);

        return Inertia::render('dashboard/comics/Index', [
            'comics' => $comics,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('dashboard/comics/Create');
    }

    public function store(StoreComicRequest $request): RedirectResponse
    {
        $comic = Comic::create([
            'title' => $request->validated('title'),
            'project_data' => [
                'panels' => [
                    ['id' => 'panel-1', 'layers' => []],
                    ['id' => 'panel-2', 'layers' => []],
                    ['id' => 'panel-3', 'layers' => []],
                ],
            ],
        ]);

        return redirect()->route('dashboard.builder.show', $comic);
    }

    public function destroy(Comic $comic): RedirectResponse
    {
        $comic->delete();

        return redirect()->route('dashboard.comics.index');
    }
}
