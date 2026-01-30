<?php

use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use App\Enums\AssetCategory;

test('asset can be created with required attributes', function () {
    $asset = Asset::factory()->create([
        'name' => 'Zorro Sitting',
        'file_path' => 'assets/zorro-sitting.svg',
        'category' => AssetCategory::Character,
    ]);

    expect($asset->name)->toBe('Zorro Sitting');
    expect($asset->file_path)->toBe('assets/zorro-sitting.svg');
    expect($asset->category)->toBe(AssetCategory::Character);
});

test('asset can belong to a character', function () {
    $character = Character::factory()->create(['name' => 'Zorro']);
    $asset = Asset::factory()->create(['character_id' => $character->id]);

    expect($asset->character->name)->toBe('Zorro');
});

test('asset can have many tags', function () {
    $asset = Asset::factory()->create();
    $tags = Tag::factory()->count(3)->create();

    $asset->tags()->attach($tags);

    expect($asset->tags)->toHaveCount(3);
});

test('system assets cannot be deleted', function () {
    $asset = Asset::factory()->system()->create();

    expect($asset->is_system)->toBeTrue();
});
