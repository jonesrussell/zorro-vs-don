<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreAssetRequest;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(): Response
    {
        $assets = Asset::with('tags', 'character')
            ->latest()
            ->paginate(24);

        $characters = Character::all();

        return Inertia::render('dashboard/assets/Index', [
            'assets' => $assets,
            'characters' => $characters,
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store('assets', 'public');

        $asset = Asset::create([
            'name' => $request->validated('name'),
            'file_path' => $path,
            'category' => $request->validated('category'),
            'character_id' => $request->validated('character_id'),
        ]);

        if ($request->has('tags')) {
            $tagIds = collect($request->validated('tags'))->map(function ($tagName) {
                return Tag::firstOrCreate(['name' => strtolower(trim($tagName))])->id;
            });
            $asset->tags()->sync($tagIds);
        }

        return redirect()->route('dashboard.assets.index');
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:50'],
        ]);

        if (isset($validated['name'])) {
            $asset->update(['name' => $validated['name']]);
        }

        if (isset($validated['tags'])) {
            $tagIds = collect($validated['tags'])->map(function ($tagName) {
                return Tag::firstOrCreate(['name' => strtolower(trim($tagName))])->id;
            });
            $asset->tags()->sync($tagIds);
        }

        return redirect()->route('dashboard.assets.index');
    }

    public function destroy(Asset $asset): RedirectResponse|JsonResponse
    {
        if ($asset->is_system) {
            abort(403, 'System assets cannot be deleted.');
        }

        Storage::disk('public')->delete($asset->file_path);
        $asset->delete();

        return redirect()->route('dashboard.assets.index');
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        $assets = Asset::with('tags', 'character')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhereHas('tags', function ($tagQuery) use ($query) {
                        $tagQuery->where('name', 'like', "%{$query}%");
                    });
            })
            ->limit(50)
            ->get();

        return response()->json(['data' => $assets]);
    }
}
