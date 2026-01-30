<?php

use App\Models\Comic;
use App\Enums\ComicStatus;

test('command publishes scheduled comics that are due', function () {
    $dueComic = Comic::factory()->scheduled(now()->subHour())->create();
    $futureComic = Comic::factory()->scheduled(now()->addHour())->create();
    $draftComic = Comic::factory()->create();

    $this->artisan('comics:publish-scheduled')
        ->assertExitCode(0);

    $dueComic->refresh();
    $futureComic->refresh();
    $draftComic->refresh();

    expect($dueComic->status)->toBe(ComicStatus::Published);
    expect($futureComic->status)->toBe(ComicStatus::Scheduled);
    expect($draftComic->status)->toBe(ComicStatus::Draft);
});

test('command outputs count of published comics', function () {
    Comic::factory()->count(3)->scheduled(now()->subHour())->create();

    $this->artisan('comics:publish-scheduled')
        ->expectsOutput('Published 3 comic(s).')
        ->assertExitCode(0);
});
