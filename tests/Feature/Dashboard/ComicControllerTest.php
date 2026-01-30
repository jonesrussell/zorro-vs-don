<?php

use App\Models\User;
use App\Models\Comic;

test('comics index requires authentication', function () {
    $this->get('/dashboard/comics')->assertRedirect('/login');
});

test('user can view comics list', function () {
    $user = User::factory()->create();
    Comic::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/dashboard/comics');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/comics/Index')
        ->has('comics.data', 3)
    );
});

test('comics are paginated', function () {
    $user = User::factory()->create();
    Comic::factory()->count(20)->create();

    $response = $this->actingAs($user)->get('/dashboard/comics');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('comics.data', 15)
        ->has('comics.links')
    );
});

test('user can create a new comic', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/dashboard/comics', [
        'title' => 'Episode 1: Test Comic',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('comics', [
        'title' => 'Episode 1: Test Comic',
        'slug' => 'episode-1-test-comic',
    ]);
});

test('comic title is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/dashboard/comics', [
        'title' => '',
    ]);

    $response->assertSessionHasErrors('title');
});

test('user can delete a comic', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $response = $this->actingAs($user)->delete("/dashboard/comics/{$comic->id}");

    $response->assertRedirect('/dashboard/comics');
    $this->assertDatabaseMissing('comics', ['id' => $comic->id]);
});
