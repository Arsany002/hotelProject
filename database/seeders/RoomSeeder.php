<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            [
                'room_title'  => 'Cozy Single Standard',
                'description' => 'A compact, sunlit single room ideal for solo travellers. Includes a memory-foam single bed, work desk, fast WiFi, and a private en-suite bathroom. Continental breakfast included.',
                'price'       => 99.00,
                'wifi'        => 'yes',
                'room_type'   => 'single',
                'capacity'    => 1,
                'total_units' => 6,
                'amenities'   => ['wifi', 'breakfast', 'tv', 'air_conditioning'],
                'is_active'   => true,
            ],
            [
                'room_title'  => 'Classic Double Room',
                'description' => 'Spacious double room with a queen-size bed, garden view, smart TV, mini-fridge, and rainfall shower. Perfect for couples and short business stays.',
                'price'       => 169.00,
                'wifi'        => 'yes',
                'room_type'   => 'double',
                'capacity'    => 2,
                'total_units' => 8,
                'amenities'   => ['wifi', 'breakfast', 'tv', 'minibar', 'air_conditioning'],
                'is_active'   => true,
            ],
            [
                'room_title'  => 'Family Double Plus',
                'description' => 'Larger double room that fits an extra rollaway bed for a child. Includes blackout curtains, a sofa nook, and a kettle with complimentary tea/coffee.',
                'price'       => 199.00,
                'wifi'        => 'yes',
                'room_type'   => 'double',
                'capacity'    => 3,
                'total_units' => 5,
                'amenities'   => ['wifi', 'breakfast', 'tv', 'minibar', 'air_conditioning', 'safe'],
                'is_active'   => true,
            ],
            [
                'room_title'  => 'Executive Suite',
                'description' => 'Two-room suite with a separate living area, work desk, marble bathroom with soaking tub, espresso machine, and complimentary access to the executive lounge.',
                'price'       => 349.00,
                'wifi'        => 'yes',
                'room_type'   => 'suite',
                'capacity'    => 3,
                'total_units' => 4,
                'amenities'   => ['wifi', 'breakfast', 'tv', 'minibar', 'safe', 'air_conditioning', 'spa_access'],
                'is_active'   => true,
            ],
            [
                'room_title'  => 'Ocean View Suite',
                'description' => 'Corner suite with floor-to-ceiling windows facing the sea. Includes a king-size bed, freestanding tub, private balcony, and turn-down service.',
                'price'       => 499.00,
                'wifi'        => 'yes',
                'room_type'   => 'suite',
                'capacity'    => 4,
                'total_units' => 3,
                'amenities'   => ['wifi', 'breakfast', 'sea_view', 'balcony', 'minibar', 'safe', 'air_conditioning', 'spa_access'],
                'is_active'   => true,
            ],
            [
                'room_title'  => 'Penthouse Deluxe',
                'description' => 'Top-floor deluxe penthouse with private terrace, jacuzzi, dining area for 6, and 24/7 butler service. The signature room of the hotel.',
                'price'       => 899.00,
                'wifi'        => 'yes',
                'room_type'   => 'deluxe',
                'capacity'    => 4,
                'total_units' => 1,
                'amenities'   => ['wifi', 'breakfast', 'sea_view', 'balcony', 'minibar', 'safe', 'air_conditioning', 'spa_access', 'gym_access'],
                'is_active'   => true,
            ],
        ];

        foreach ($rooms as $r) {
            Room::updateOrCreate(['room_title' => $r['room_title']], $r);
        }
    }
}
