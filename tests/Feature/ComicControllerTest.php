<?php

use App\Models\Comic;

test('can view published comic by slug', function () {
    $comic = Comic::factory()->published()->create([
        'title' => 'Test Comic',
        'slug' => 'test-comic',
    ]);

    $response = $this->get('/comic/test-comic');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Comic')
        ->has('comic', fn ($comicProp) => $comicProp
            ->where('title', 'Test Comic')
            ->etc()
        )
    );
});

test('cannot view draft comic', function () {
    $comic = Comic::factory()->create([
        'slug' => 'draft-comic',
    ]);

    $response = $this->get('/comic/draft-comic');

    $response->assertNotFound();
});

test('comic page includes prev and next navigation', function () {
    $first = Comic::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $middle = Comic::factory()->published()->create(['published_at' => now()->subDay()]);
    $last = Comic::factory()->published()->create(['published_at' => now()]);

    $response = $this->get("/comic/{$middle->slug}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('prevComic')
        ->has('nextComic')
    );
});

test('archive endpoint returns paginated comics', function () {
    Comic::factory()->count(20)->published()->create();

    $response = $this->get('/archive?page=2');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('comics.data')
        ->where('comics.current_page', 2)
    );
});
