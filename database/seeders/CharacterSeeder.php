<?php

namespace Database\Seeders;

use App\Models\Character;
use Illuminate\Database\Seeder;

class CharacterSeeder extends Seeder
{
    /**
     * Seed the three main characters: Zorro, Don, Dara.
     */
    public function run(): void
    {
        $characters = [
            ['name' => 'Zorro', 'color' => '#1a1a2e', 'sort_order' => 0],
            ['name' => 'Don', 'color' => '#6b4226', 'sort_order' => 1],
            ['name' => 'Dara', 'color' => '#c0392b', 'sort_order' => 2],
        ];

        foreach ($characters as $data) {
            Character::updateOrCreate(
                ['name' => $data['name']],
                $data,
            );
        }
    }
}
