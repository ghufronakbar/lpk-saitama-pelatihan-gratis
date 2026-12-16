<?php

namespace Database\Factories;

use App\Models\SelectionSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SelectionSchedule>
 */
class SelectionScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'place' => fake()->city(),
            'date' => now()->addDays(fake()->numberBetween(1, 60))->toDateString(),
            'time' => null,
            'description' => null,
        ];
    }

    public function past(): static
    {
        return $this->state(fn () => ['date' => now()->subDays(7)->toDateString()]);
    }
}
