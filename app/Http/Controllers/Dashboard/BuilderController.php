<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Comic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Save a rendered image (PNG data URL) for the comic and set rendered_path.
     */
    public function render(Request $request, Comic $comic): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'string'], // data URL: data:image/png;base64,...
        ]);

        $dataUrl = $validated['image'];
        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return response()->json(['message' => 'Invalid image data'], 422);
        }

        $data = base64_decode(preg_replace('#^data:image/png;base64,#', '', $dataUrl), true);
        if ($data === false) {
            return response()->json(['message' => 'Invalid base64 image'], 422);
        }

        $path = 'comics/'.$comic->slug.'.png';
        Storage::disk('public')->put($path, $data);

        $comic->update([
            'rendered_path' => $path,
            'thumbnail_path' => $path,
        ]);

        return response()->json([
            'success' => true,
            'rendered_path' => $path,
            'comic' => $comic->fresh(),
        ]);
    }
}
