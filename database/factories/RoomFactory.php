<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['single', 'double', 'suite', 'deluxe']);
        $price = match ($type) {
            'single' => $this->faker->numberBetween(80, 120),
            'double' => $this->faker->numberBetween(140, 220),
            'suite'  => $this->faker->numberBetween(280, 450),
            'deluxe' => $this->faker->numberBetween(500, 900),
        };

        return [
            'room_title'  => ucfirst($type) . ' ' . $this->faker->word() . ' ' . $this->faker->numberBetween(100, 999),
            'image'       => null,
            'description' => $this->faker->paragraph(3),
            'price'       => $price,
            'wifi'        => 'yes',
            'room_type'   => $type,
            'capacity'    => $type === 'single' ? 1 : ($type === 'double' ? 2 : 4),
            'total_units' => $this->faker->numberBetween(2, 8),
            'amenities'   => $this->faker->randomElements(
                ['wifi', 'breakfast', 'sea_view', 'balcony', 'air_conditioning', 'minibar', 'safe', 'tv', 'gym_access', 'spa_access'],
                $this->faker->numberBetween(3, 6)
            ),
            'is_active'   => true,
        ];
    }
}
