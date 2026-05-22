<?php

namespace Tests\Feature\Ai;

use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function room(array $overrides = []): Room
    {
        return Room::factory()->create(array_merge([
            'room_type'   => 'double',
            'price'       => 150,
            'capacity'    => 2,
            'total_units' => 2,
            'is_active'   => true,
        ], $overrides));
    }

    public function test_price_for_computes_total_correctly(): void
    {
        $room = $this->room(['price' => 120]);
        $svc  = new BookingService();

        $result = $svc->priceFor($room->id, now()->addDay()->toDateString(), now()->addDays(4)->toDateString());

        $this->assertSame(3, $result['nights']);
        $this->assertSame(120.0, $result['nightly_rate']);
        $this->assertSame(360.0, $result['total']);
        $this->assertSame('USD', $result['currency']);
    }

    public function test_create_booking_decrements_availability(): void
    {
        $room = $this->room(['total_units' => 1]);
        $svc  = new BookingService();

        $a = $svc->createBooking([
            'room_id'     => $room->id,
            'guest_name'  => 'Ada',
            'guest_email' => 'ada@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(3)->toDateString(),
            'guests'      => 2,
        ]);

        $this->assertSame(Booking::STATUS_CONFIRMED, $a->status);
        $this->assertSame(2, $a->nights);
        $this->assertSame('300.00', (string) $a->total_amount);

        // Second booking on overlapping dates must fail — only 1 unit.
        $this->expectException(RuntimeException::class);
        $svc->createBooking([
            'room_id'     => $room->id,
            'guest_name'  => 'Grace',
            'guest_email' => 'grace@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(3)->toDateString(),
        ]);
    }

    public function test_create_booking_is_idempotent(): void
    {
        $room = $this->room();
        $svc  = new BookingService();
        $data = [
            'room_id'     => $room->id,
            'guest_name'  => 'Linus',
            'guest_email' => 'linus@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(2)->toDateString(),
        ];

        $first  = $svc->createBooking($data, 'idem-key-1');
        $second = $svc->createBooking($data, 'idem-key-1');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Booking::count());
    }

    public function test_create_booking_rejects_past_dates(): void
    {
        $room = $this->room();
        $svc  = new BookingService();
        $this->expectException(InvalidArgumentException::class);
        $svc->createBooking([
            'room_id'     => $room->id,
            'guest_name'  => 'Past',
            'guest_email' => 'past@example.com',
            'check_in'    => now()->subDay()->toDateString(),
            'check_out'   => now()->addDay()->toDateString(),
        ]);
    }

    public function test_create_booking_enforces_capacity(): void
    {
        $room = $this->room(['capacity' => 2]);
        $svc  = new BookingService();
        $this->expectException(InvalidArgumentException::class);
        $svc->createBooking([
            'room_id'     => $room->id,
            'guest_name'  => 'Big Family',
            'guest_email' => 'fam@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(2)->toDateString(),
            'guests'      => 5,
        ]);
    }

    public function test_payment_token_is_fingerprinted_not_stored_raw(): void
    {
        $room = $this->room();
        $svc  = new BookingService();
        $b = $svc->createBooking([
            'room_id'       => $room->id,
            'guest_name'    => 'Tok',
            'guest_email'   => 'tok@example.com',
            'check_in'      => now()->addDay()->toDateString(),
            'check_out'     => now()->addDays(2)->toDateString(),
            'payment_token' => '4242424242424242',
        ]);

        $this->assertNotNull($b->payment_token);
        $this->assertStringStartsWith('tok_', $b->payment_token);
        $this->assertStringNotContainsString('4242424242424242', (string) $b->payment_token);
        $this->assertSame('authorized', $b->payment_status);
    }

    public function test_availability_filters_work(): void
    {
        $cheap = $this->room(['price' => 80,  'room_type' => 'single', 'capacity' => 1]);
        $lux   = $this->room(['price' => 500, 'room_type' => 'suite',  'capacity' => 4]);
        $svc   = new BookingService();

        $results = $svc->availability(
            now()->addDay()->toDateString(),
            now()->addDays(3)->toDateString(),
            guests: 1, roomType: null, maxPrice: 100
        );
        $ids = array_column($results, 'room_id');
        $this->assertContains($cheap->id, $ids);
        $this->assertNotContains($lux->id, $ids);
    }
}
