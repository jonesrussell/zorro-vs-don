<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Comic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuilderController extends Controller
{
    public function show(Comic $comic): Response
    {
        $assets = Asset::with('tags', 'character')->get();
        $characters = Character::all();

        return Inertia::render('dashboard/builder/Show', [
            'comic' => $comic,
            'assets' => $assets,
            'characters' => $characters,
        ]);
    }

    public function save(Request $request, Comic $comic): JsonResponse
    {
        $validated = $request->validate([
            'project_data' => ['required', 'array'],
            'project_data.panels' => ['required', 'array'],
        ]);

        $comic->update([
            'project_data' => $validated['project_data'],
        ]);

        return response()->json(['success' => true]);
    }

    public function publish(Request $request, Comic $comic): JsonResponse
    {
        $validated = $request->validate([
            'publish_now' => ['required', 'boolean'],
            'scheduled_at' => ['required_if:publish_now,false', 'nullable', 'date'],
        ]);

        if ($validated['publish_now']) {
            $comic->publish();
        } else {
            $comic->schedule(new \DateTime($validated['scheduled_at']));
        }

        return response()->json([
            'success' => true,
            'comic' => $comic->fresh(),
        ]);
    }
}
