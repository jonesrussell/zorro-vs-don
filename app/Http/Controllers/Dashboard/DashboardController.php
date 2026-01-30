<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ComicStatus;
use App\Http\Controllers\Controller;
use App\Models\Comic;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $recentComics = Comic::query()
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'drafts' => Comic::where('status', ComicStatus::Draft)->count(),
            'published' => Comic::where('status', ComicStatus::Published)->count(),
            'total' => Comic::count(),
        ];

        return Inertia::render('Dashboard', [
            'recentComics' => $recentComics,
            'stats' => $stats,
        ]);
    }
}
