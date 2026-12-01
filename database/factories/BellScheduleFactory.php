<?php

namespace Database\Factories;

use App\Models\BellSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BellSchedule>
 */
class BellScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'time' => '08:00:00',
            'days' => [1, 2, 3, 4, 5],
            'sound' => null,
            'is_active' => true,
        ];
    }
}
