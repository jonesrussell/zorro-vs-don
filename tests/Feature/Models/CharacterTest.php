<?php

use App\Models\Asset;
use App\Models\Character;

test('character can be created with required attributes', function () {
    $character = Character::factory()->create([
        'name' => 'Zorro',
        'color' => '#00FF00',
        'sort_order' => 1,
    ]);

    expect($character->name)->toBe('Zorro');
    expect($character->color)->toBe('#00FF00');
    expect($character->sort_order)->toBe(1);
});

test('characters are ordered by sort_order by default', function () {
    Character::factory()->create(['name' => 'Dara', 'sort_order' => 3]);
    Character::factory()->create(['name' => 'Zorro', 'sort_order' => 1]);
    Character::factory()->create(['name' => 'Donnie', 'sort_order' => 2]);

    $characters = Character::all();

    expect($characters->pluck('name')->toArray())->toBe(['Zorro', 'Donnie', 'Dara']);
});

test('character has many assets', function () {
    $character = Character::factory()->create(['name' => 'Zorro']);
    Asset::factory()->count(3)->create(['character_id' => $character->id]);

    expect($character->assets)->toHaveCount(3);
});
