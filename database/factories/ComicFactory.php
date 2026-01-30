<?php

namespace Database\Factories;

use App\Enums\ComicStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Comic>
 */
class ComicFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Episode ' . fake()->numberBetween(1, 100) . ': ' . fake()->sentence(3);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'project_data' => $this->defaultProjectData(),
            'status' => ComicStatus::Draft,
            'published_at' => null,
            'rendered_path' => null,
            'thumbnail_path' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ComicStatus::Published,
            'published_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    public function scheduled(\DateTimeInterface $at = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ComicStatus::Scheduled,
            'published_at' => $at ?? fake()->dateTimeBetween('now', '+7 days'),
        ]);
    }

    private function defaultProjectData(): array
    {
        return [
            'panels' => [
                ['id' => 'panel-1', 'layers' => []],
                ['id' => 'panel-2', 'layers' => []],
                ['id' => 'panel-3', 'layers' => []],
            ],
        ];
    }
}
