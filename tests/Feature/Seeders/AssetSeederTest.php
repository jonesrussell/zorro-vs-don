<?php

use App\Enums\AssetCategory;
use App\Models\Asset;
use Database\Seeders\AssetSeeder;
use Database\Seeders\CharacterSeeder;

beforeEach(function () {
    $this->seed(CharacterSeeder::class);
});

test('asset seeder creates lawn component assets with correct names and category', function () {
    $this->seed(AssetSeeder::class);

    $lawnNames = [
        'Lawn (full)',
        'Lawn – Sky',
        'Lawn – Grass',
        'Lawn – Tree',
        'Lawn – Fence',
        'Lawn – Bushes',
        'Lawn – Hills',
    ];

    foreach ($lawnNames as $name) {
        $asset = Asset::where('name', $name)->first();
        expect($asset)->not->toBeNull();
        expect($asset->category)->toBe(AssetCategory::Background);
        expect($asset->is_system)->toBeTrue();
    }
});

test('asset seeder creates character pose assets with correct names and category', function () {
    $this->seed(AssetSeeder::class);

    $characterNames = [
        'Zorro – Happy',
        'Zorro – Standing',
        'Don – Angry',
        'Don – Pointing',
        'Dara – Hands on hips',
        'Dara – Waving',
    ];

    foreach ($characterNames as $name) {
        $asset = Asset::where('name', $name)->first();
        expect($asset)->not->toBeNull();
        expect($asset->category)->toBe(AssetCategory::Character);
        expect($asset->character_id)->not->toBeNull();
        expect($asset->is_system)->toBeTrue();
    }
});
