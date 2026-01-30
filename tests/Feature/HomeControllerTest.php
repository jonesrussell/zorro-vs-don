<?php

use App\Models\Comic;

test('home page shows latest published comic', function () {
    Comic::factory()->published()->create(['title' => 'Latest Comic', 'published_at' => now()]);
    Comic::factory()->published()->create(['title' => 'Older Comic', 'published_at' => now()->subDay()]);
    Comic::factory()->create(['title' => 'Draft Comic']); // Not published

    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Home')
        ->has('latestComic', fn ($comic) => $comic
            ->where('title', 'Latest Comic')
            ->etc()
        )
    );
});

test('home page shows archive of published comics', function () {
    Comic::factory()->count(5)->published()->create();
    Comic::factory()->create(); // Draft, should not appear

    $response = $this->get('/');

    $response->assertOk();
    // Archive has 4 items because the latest is shown separately
    $response->assertInertia(fn ($page) => $page
        ->has('archive.data', 4)
    );
});

test('home page works with no published comics', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Home')
        ->where('latestComic', null)
    );
});
