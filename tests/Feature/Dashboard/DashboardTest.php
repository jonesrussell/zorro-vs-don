<?php

use App\Enums\ComicStatus;
use App\Models\Comic;
use App\Models\User;

test('dashboard requires authentication', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});

test('authenticated user can view dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('dashboard shows recent comics', function () {
    $user = User::factory()->create();
    Comic::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentComics', 3)
    );
});

test('dashboard shows comic stats', function () {
    $user = User::factory()->create();
    Comic::factory()->count(2)->create(['status' => ComicStatus::Draft]);
    Comic::factory()->count(3)->published()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('stats', fn ($stats) => $stats
            ->where('drafts', 2)
            ->where('published', 3)
            ->where('total', 5)
        )
    );
});
