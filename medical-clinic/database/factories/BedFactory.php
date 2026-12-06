<?php

namespace Database\Factories;

use App\Models\Bed;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bed>
 */
class BedFactory extends Factory
{
    protected $model = Bed::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            // Unique so several beds in the same room never collide on (room_id, bed_number)
            'bed_number' => 'B-'.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
