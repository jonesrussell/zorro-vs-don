<?php

use App\Models\User;
use App\Models\Comic;
use App\Models\Asset;
use App\Models\Character;

test('builder requires authentication', function () {
    $comic = Comic::factory()->create();

    $this->get("/dashboard/builder/{$comic->id}")->assertRedirect('/login');
});

test('user can view builder for a comic', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create(['title' => 'Test Comic']);

    $response = $this->actingAs($user)->get("/dashboard/builder/{$comic->id}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/builder/Show')
        ->has('comic', fn ($comicProp) => $comicProp
            ->where('title', 'Test Comic')
            ->etc()
        )
    );
});

test('builder includes assets grouped by character', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();
    $character = Character::factory()->create(['name' => 'Zorro']);
    Asset::factory()->count(2)->create(['character_id' => $character->id]);
    Asset::factory()->count(3)->create(['character_id' => null]);

    $response = $this->actingAs($user)->get("/dashboard/builder/{$comic->id}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('assets')
        ->has('characters')
    );
});

test('user can save comic project data', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [['type' => 'asset', 'assetId' => 1]]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->put("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('comics', [
        'id' => $comic->id,
    ]);

    $comic->refresh();
    expect($comic->project_data)->toBe($projectData);
});

test('user can publish comic immediately', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $response = $this->actingAs($user)->post("/dashboard/builder/{$comic->id}/publish", [
        'publish_now' => true,
    ]);

    $response->assertOk();

    $comic->refresh();
    expect($comic->status)->toBe(\App\Enums\ComicStatus::Published);
    expect($comic->published_at)->not->toBeNull();
});

test('user can schedule comic for later', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();
    $scheduledAt = now()->addDay()->startOfHour();

    $response = $this->actingAs($user)->post("/dashboard/builder/{$comic->id}/publish", [
        'publish_now' => false,
        'scheduled_at' => $scheduledAt->toIso8601String(),
    ]);

    $response->assertOk();

    $comic->refresh();
    expect($comic->status)->toBe(\App\Enums\ComicStatus::Scheduled);
    expect($comic->published_at->toDateTimeString())->toBe($scheduledAt->toDateTimeString());
});
