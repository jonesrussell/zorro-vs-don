<?php

namespace Database\Seeders;

use App\Enums\AssetCategory;
use App\Models\Asset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AssetSeeder extends Seeder
{
    /**
     * Seed system SVG assets (bubbles, effects, placeholder character).
     * Copies SVGs from resources/svg/system to storage and creates Asset records.
     */
    public function run(): void
    {
        $disk = Storage::disk('public');
        $sourceDir = resource_path('svg/system');

        if (! is_dir($sourceDir)) {
            return;
        }

        $bubbles = [
            'speech-bubble-oval.svg' => 'Speech bubble (oval)',
            'speech-bubble-rect.svg' => 'Speech bubble (rect)',
            'speech-bubble-cloud.svg' => 'Speech bubble (cloud)',
            'speech-bubble-jagged.svg' => 'Speech bubble (jagged)',
            'thought-bubble.svg' => 'Thought bubble',
        ];

        $effects = [
            'effect-pow.svg' => 'POW!',
            'effect-zoom-lines.svg' => 'Zoom lines',
        ];

        $characters = [
            'character-placeholder.svg' => 'Character placeholder',
        ];

        foreach ($bubbles as $file => $name) {
            $this->seedAsset($sourceDir, $file, $name, AssetCategory::Bubble, $disk);
        }

        foreach ($effects as $file => $name) {
            $this->seedAsset($sourceDir, $file, $name, AssetCategory::Effect, $disk);
        }

        foreach ($characters as $file => $name) {
            $this->seedAsset($sourceDir, $file, $name, AssetCategory::Character, $disk);
        }
    }

    private function seedAsset(string $sourceDir, string $file, string $name, AssetCategory $category, \Illuminate\Contracts\Filesystem\Filesystem $disk): void
    {
        $path = "{$sourceDir}/{$file}";
        if (! is_file($path)) {
            return;
        }

        $storagePath = 'assets/'.$file;
        $disk->put($storagePath, file_get_contents($path));

        Asset::updateOrCreate(
            [
                'file_path' => $storagePath,
            ],
            [
                'name' => $name,
                'category' => $category,
                'character_id' => null,
                'thumbnail_path' => null,
                'metadata' => [],
                'is_system' => true,
            ]
        );
    }
}
