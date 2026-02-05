<?php

namespace Database\Seeders;

use App\Enums\AssetCategory;
use App\Models\Asset;
use App\Models\Character;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AssetSeeder extends Seeder
{
    /**
     * Seed system SVG assets (bubbles, effects, characters, backgrounds).
     * Copies SVGs from resources/svg/ to storage and creates Asset records.
     */
    public function run(): void
    {
        $disk = Storage::disk('public');

        $this->seedSystemAssets($disk);
        $this->seedCharacterAssets($disk);
        $this->seedBackgroundAssets($disk);
    }

    private function seedSystemAssets(\Illuminate\Contracts\Filesystem\Filesystem $disk): void
    {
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

    private function seedCharacterAssets(\Illuminate\Contracts\Filesystem\Filesystem $disk): void
    {
        $baseDir = resource_path('svg/characters');

        if (! is_dir($baseDir)) {
            return;
        }

        $characterDirs = [
            'zorro' => 'Zorro',
            'don' => 'Don',
            'dara' => 'Dara',
        ];

        foreach ($characterDirs as $dirName => $characterName) {
            $character = Character::where('name', $characterName)->first();

            if (! $character) {
                continue;
            }

            $dirPath = "{$baseDir}/{$dirName}";

            if (! is_dir($dirPath)) {
                continue;
            }

            $files = glob("{$dirPath}/*.svg");

            foreach ($files as $filePath) {
                $fileName = basename($filePath);
                $poseName = ucfirst(str_replace(['.svg', '-'], ['', ' '], $fileName));
                $name = "{$characterName} - {$poseName}";
                $storagePath = "assets/characters/{$dirName}/{$fileName}";

                $disk->put($storagePath, file_get_contents($filePath));

                Asset::updateOrCreate(
                    ['file_path' => $storagePath],
                    [
                        'name' => $name,
                        'category' => AssetCategory::Character,
                        'character_id' => $character->id,
                        'thumbnail_path' => null,
                        'metadata' => ['pose' => str_replace('.svg', '', $fileName)],
                        'is_system' => true,
                    ]
                );
            }
        }
    }

    private function seedBackgroundAssets(\Illuminate\Contracts\Filesystem\Filesystem $disk): void
    {
        $sourceDir = resource_path('svg/backgrounds');

        if (! is_dir($sourceDir)) {
            return;
        }

        $lawnDisplayNames = [
            'lawn.svg' => 'Lawn (full)',
            'lawn-sky.svg' => 'Lawn – Sky',
            'lawn-grass.svg' => 'Lawn – Grass',
            'lawn-tree.svg' => 'Lawn – Tree',
            'lawn-fence.svg' => 'Lawn – Fence',
            'lawn-bushes.svg' => 'Lawn – Bushes',
            'lawn-hills.svg' => 'Lawn – Hills',
        ];

        $files = glob("{$sourceDir}/*.svg");

        foreach ($files as $filePath) {
            $fileName = basename($filePath);
            $name = $lawnDisplayNames[$fileName]
                ?? ucfirst(str_replace(['.svg', '-'], ['', ' '], $fileName));
            $storagePath = "assets/backgrounds/{$fileName}";

            $disk->put($storagePath, file_get_contents($filePath));

            Asset::updateOrCreate(
                ['file_path' => $storagePath],
                [
                    'name' => $name,
                    'category' => AssetCategory::Background,
                    'character_id' => null,
                    'thumbnail_path' => null,
                    'metadata' => [],
                    'is_system' => true,
                ]
            );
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
