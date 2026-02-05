<?php

use App\Models\Asset;
use App\Models\Character;
use App\Models\Comic;
use App\Models\User;

test('builder requires authentication', function () {
    $comic = Comic::factory()->create();

    $this->get("/dashboard/builder/{$comic->id}")->assertRedirect('/login');
});

test('missing comic redirects to dashboard with flash when requested via Inertia', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get('/dashboard/builder/99999', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => '1',
        ]);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('error', 'Comic not found.');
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

test('user can save comic project data with scaleX and scaleY', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [
                [
                    'type' => 'asset',
                    'layerId' => 'layer-1',
                    'assetId' => 1,
                    'x' => 10,
                    'y' => 20,
                    'scaleX' => 1.5,
                    'scaleY' => 1.5,
                    'rotation' => 0,
                    'opacity' => 1,
                    'zIndex' => 0,
                    'visible' => true,
                ],
            ]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->put("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertOk();

    $comic->refresh();
    $savedLayer = $comic->project_data['panels'][0]['layers'][0];
    expect($savedLayer['type'])->toBe('asset');
    expect($savedLayer['assetId'])->toBe(1);
    expect($savedLayer['scaleX'])->toBe(1.5);
    expect($savedLayer['scaleY'])->toBe(1.5);
    expect($savedLayer['x'])->toBe(10);
    expect($savedLayer['y'])->toBe(20);
});

test('user can save comic project data with text layers', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [
                [
                    'type' => 'text',
                    'layerId' => 'text-1',
                    'text' => 'Hello World',
                    'fontFamily' => 'Arial',
                    'fontSize' => 24,
                    'fontColor' => '#000000',
                    'fontStyle' => 'bold',
                    'align' => 'center',
                    'x' => 50,
                    'y' => 100,
                    'width' => 200,
                    'height' => 40,
                    'scaleX' => 1,
                    'scaleY' => 1,
                    'rotation' => 0,
                    'opacity' => 0.8,
                    'zIndex' => 1,
                    'visible' => true,
                ],
            ]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->put("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertOk();

    $comic->refresh();
    expect($comic->project_data['panels'][0]['layers'][0]['type'])->toBe('text');
    expect($comic->project_data['panels'][0]['layers'][0]['text'])->toBe('Hello World');
});

test('save rejects invalid layer type', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [
                [
                    'type' => 'invalid',
                    'layerId' => 'layer-1',
                    'x' => 0,
                    'y' => 0,
                    'scaleX' => 1,
                    'scaleY' => 1,
                    'rotation' => 0,
                    'opacity' => 1,
                    'zIndex' => 0,
                    'visible' => true,
                ],
            ]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->putJson("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertUnprocessable();
});

test('save rejects wrong panel count', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => []],
            ['id' => 'panel-2', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->putJson("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertUnprocessable();
});

test('save validates opacity between 0 and 1', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [
                [
                    'type' => 'asset',
                    'layerId' => 'layer-1',
                    'assetId' => 1,
                    'x' => 0,
                    'y' => 0,
                    'scaleX' => 1,
                    'scaleY' => 1,
                    'rotation' => 0,
                    'opacity' => 2.5,
                    'zIndex' => 0,
                    'visible' => true,
                ],
            ]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->putJson("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertUnprocessable();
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
