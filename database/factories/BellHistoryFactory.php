<?php

namespace Database\Factories;

use App\Models\BellHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BellHistory>
 */
class BellHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bell_schedule_id' => null,
            'user_id' => null,
            'operation' => 'manual',
            'sound' => null,
            'scheduled_for' => null,
            'status' => 'pending',
            'message' => null,
        ];
    }
}
