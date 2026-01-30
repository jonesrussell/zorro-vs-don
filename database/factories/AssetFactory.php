<?php

namespace Database\Factories;

use App\Enums\AssetCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'file_path' => 'assets/' . fake()->uuid() . '.svg',
            'category' => fake()->randomElement(AssetCategory::cases()),
            'character_id' => null,
            'thumbnail_path' => null,
            'metadata' => [
                'width' => fake()->numberBetween(100, 500),
                'height' => fake()->numberBetween(100, 500),
            ],
            'is_system' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_system' => true,
        ]);
    }

    public function forCharacter(\App\Models\Character $character): static
    {
        return $this->state(fn (array $attributes) => [
            'character_id' => $character->id,
            'category' => AssetCategory::Character,
        ]);
    }
}
