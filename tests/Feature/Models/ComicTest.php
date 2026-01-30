<?php

use App\Models\Comic;
use App\Enums\ComicStatus;

test('comic can be created with required attributes', function () {
    $comic = Comic::factory()->create([
        'title' => 'Episode 1: The Beginning',
        'slug' => 'episode-1-the-beginning',
    ]);

    expect($comic->title)->toBe('Episode 1: The Beginning');
    expect($comic->slug)->toBe('episode-1-the-beginning');
    expect($comic->status)->toBe(ComicStatus::Draft);
});

test('comic generates slug from title automatically', function () {
    $comic = Comic::factory()->create([
        'title' => 'Episode 2: Dirty Sheets!',
        'slug' => null,
    ]);

    expect($comic->slug)->toBe('episode-2-dirty-sheets');
});

test('comic can be published', function () {
    $comic = Comic::factory()->create();

    $comic->publish();

    expect($comic->status)->toBe(ComicStatus::Published);
    expect($comic->published_at)->not->toBeNull();
});

test('comic can be scheduled', function () {
    $comic = Comic::factory()->create();
    $scheduledAt = now()->addDay();

    $comic->schedule($scheduledAt);

    expect($comic->status)->toBe(ComicStatus::Scheduled);
    expect($comic->published_at->toDateTimeString())->toBe($scheduledAt->toDateTimeString());
});

test('published comics are ordered by published_at descending', function () {
    Comic::factory()->published()->create(['title' => 'First', 'published_at' => now()->subDays(2)]);
    Comic::factory()->published()->create(['title' => 'Second', 'published_at' => now()->subDay()]);
    Comic::factory()->published()->create(['title' => 'Third', 'published_at' => now()]);

    $comics = Comic::published()->get();

    expect($comics->pluck('title')->toArray())->toBe(['Third', 'Second', 'First']);
});

test('draft comics are not included in published scope', function () {
    Comic::factory()->published()->create(['title' => 'Published']);
    Comic::factory()->create(['title' => 'Draft']);

    $comics = Comic::published()->get();

    expect($comics)->toHaveCount(1);
    expect($comics->first()->title)->toBe('Published');
});
