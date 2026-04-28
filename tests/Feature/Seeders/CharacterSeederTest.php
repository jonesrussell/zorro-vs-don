<?php

use App\Models\Character;
use Database\Seeders\CharacterSeeder;

test('character seeder creates three characters', function () {
    $this->seed(CharacterSeeder::class);

    expect(Character::count())->toBe(3);
    expect(Character::where('name', 'Zorro')->exists())->toBeTrue();
    expect(Character::where('name', 'Don')->exists())->toBeTrue();
    expect(Character::where('name', 'Dara')->exists())->toBeTrue();
});

test('character seeder is idempotent', function () {
    $this->seed(CharacterSeeder::class);
    $this->seed(CharacterSeeder::class);

    expect(Character::count())->toBe(3);
});

test('character seeder sets correct colors and sort order', function () {
    $this->seed(CharacterSeeder::class);

    $zorro = Character::where('name', 'Zorro')->first();
    expect($zorro->color)->toBe('#1a1a2e');
    expect($zorro->sort_order)->toBe(0);

    $don = Character::where('name', 'Don')->first();
    expect($don->color)->toBe('#6b4226');
    expect($don->sort_order)->toBe(1);

    $dara = Character::where('name', 'Dara')->first();
    expect($dara->color)->toBe('#c0392b');
    expect($dara->sort_order)->toBe(2);
});
