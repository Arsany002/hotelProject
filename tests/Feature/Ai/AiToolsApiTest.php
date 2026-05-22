<?php

namespace Tests\Feature\Ai;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiToolsApiTest extends TestCase
{
    use RefreshDatabase;

    private function auth(): array
    {
        return ['Authorization' => 'Bearer test-service-token'];
    }

    public function test_endpoints_require_service_token(): void
    {
        $this->postJson('/api/ai/tools/search-rooms')->assertStatus(401);
        $this->postJson('/api/ai/tools/availability')->assertStatus(401);
    }

    public function test_search_rooms_returns_active_rooms(): void
    {
        Room::factory()->create(['is_active' => true,  'room_title' => 'Sunny Single', 'room_type' => 'single', 'price' => 99]);
        Room::factory()->create(['is_active' => false, 'room_title' => 'Hidden Room',  'room_type' => 'single']);

        $resp = $this->withHeaders($this->auth())
            ->postJson('/api/ai/tools/search-rooms', ['room_type' => 'single']);

        $resp->assertOk()->assertJsonPath('ok', true);
        $titles = array_column($resp->json('data.rooms'), 'room_title');
        $this->assertContains('Sunny Single', $titles);
        $this->assertNotContains('Hidden Room', $titles);
    }

    public function test_availability_endpoint_returns_units(): void
    {
        $room = Room::factory()->create(['total_units' => 3, 'price' => 200, 'capacity' => 2]);

        $resp = $this->withHeaders($this->auth())->postJson('/api/ai/tools/availability', [
            'check_in'  => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'guests'    => 2,
        ]);

        $resp->assertOk()->assertJsonPath('ok', true);
        $entry = collect($resp->json('data.results'))->firstWhere('room_id', $room->id);
        $this->assertNotNull($entry);
        $this->assertSame(3, $entry['units_available']);
        $this->assertTrue($entry['is_available']);
    }

    public function test_create_booking_endpoint_is_idempotent(): void
    {
        $room = Room::factory()->create(['price' => 150, 'capacity' => 2, 'total_units' => 1]);
        $body = [
            'room_id'     => $room->id,
            'guest_name'  => 'Ada Lovelace',
            'guest_email' => 'ada@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(3)->toDateString(),
            'guests'      => 2,
        ];

        $h = array_merge($this->auth(), ['Idempotency-Key' => 'idem-xyz']);

        $r1 = $this->withHeaders($h)->postJson('/api/ai/tools/bookings', $body)->assertStatus(201);
        $r2 = $this->withHeaders($h)->postJson('/api/ai/tools/bookings', $body)->assertStatus(201);

        $this->assertSame($r1->json('data.reference'), $r2->json('data.reference'));
        $this->assertSame(1, Booking::count());
    }

    public function test_create_booking_fails_when_room_full(): void
    {
        $room = Room::factory()->create(['price' => 150, 'capacity' => 2, 'total_units' => 1]);

        // Pre-existing booking that occupies the only unit.
        Booking::create([
            'reference'    => (string) \Illuminate\Support\Str::uuid(),
            'room_id'      => $room->id,
            'guest_name'   => 'X', 'guest_email' => 'x@example.com',
            'check_in'     => now()->addDay()->toDateString(),
            'check_out'    => now()->addDays(3)->toDateString(),
            'guests'       => 1,
            'nightly_rate' => 150, 'nights' => 2, 'total_amount' => 300,
            'currency'     => 'USD', 'status' => 'confirmed', 'source' => 'web',
        ]);

        $resp = $this->withHeaders($this->auth())->postJson('/api/ai/tools/bookings', [
            'room_id'     => $room->id,
            'guest_name'  => 'Y',
            'guest_email' => 'y@example.com',
            'check_in'    => now()->addDay()->toDateString(),
            'check_out'   => now()->addDays(3)->toDateString(),
        ]);
        $resp->assertStatus(409)->assertJsonPath('ok', false);
    }

    public function test_price_endpoint(): void
    {
        $room = Room::factory()->create(['price' => 200]);
        $resp = $this->withHeaders($this->auth())->postJson('/api/ai/tools/price', [
            'room_id'   => $room->id,
            'check_in'  => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
        ]);
        $resp->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.nights', 3)
            ->assertJsonPath('data.total', 600);
    }
}
