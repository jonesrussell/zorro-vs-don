<?php

use App\Models\Tag;

test('tag can be created with name', function () {
    $tag = Tag::factory()->create(['name' => 'sitting']);

    expect($tag->name)->toBe('sitting');
});

test('tag name is unique', function () {
    Tag::factory()->create(['name' => 'smug']);

    expect(fn () => Tag::factory()->create(['name' => 'smug']))
        ->toThrow(\Illuminate\Database\QueryException::class);
});
