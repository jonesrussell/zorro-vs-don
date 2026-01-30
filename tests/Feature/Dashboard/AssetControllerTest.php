<?php

use App\Models\User;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use App\Enums\AssetCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('assets index requires authentication', function () {
    $this->get('/dashboard/assets')->assertRedirect('/login');
});

test('user can view assets list', function () {
    $user = User::factory()->create();
    Asset::factory()->count(5)->create();

    $response = $this->actingAs($user)->get('/dashboard/assets');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/assets/Index')
        ->has('assets.data', 5)
    );
});

test('user can upload an SVG asset', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $svg = UploadedFile::fake()->create('zorro.svg', 100, 'image/svg+xml');

    $response = $this->actingAs($user)->post('/dashboard/assets', [
        'name' => 'Zorro Standing',
        'file' => $svg,
        'category' => 'character',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('assets', [
        'name' => 'Zorro Standing',
        'category' => 'character',
    ]);
});

test('user can update asset details', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create(['name' => 'Old Name']);

    $response = $this->actingAs($user)->put("/dashboard/assets/{$asset->id}", [
        'name' => 'New Name',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('assets', [
        'id' => $asset->id,
        'name' => 'New Name',
    ]);
});

test('user can delete non-system asset', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create(['is_system' => false]);

    $response = $this->actingAs($user)->delete("/dashboard/assets/{$asset->id}");

    $response->assertRedirect();
    $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
});

test('user cannot delete system asset', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->system()->create();

    $response = $this->actingAs($user)->delete("/dashboard/assets/{$asset->id}");

    $response->assertForbidden();
    $this->assertDatabaseHas('assets', ['id' => $asset->id]);
});

test('user can search assets by name and tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create(['name' => 'sitting']);
    $asset1 = Asset::factory()->create(['name' => 'Zorro Sitting']);
    $asset1->tags()->attach($tag);
    Asset::factory()->create(['name' => 'Donnie Standing']);

    $response = $this->actingAs($user)->get('/dashboard/assets/search?q=sitting');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
});
