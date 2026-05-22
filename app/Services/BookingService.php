<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Single source of truth for availability/pricing/booking writes.
 *
 * The Laravel HTTP controllers AND the Python AI microservice both go through
 * these methods (the microservice via the JSON API that wraps this service),
 * so every booking is consistent and audited.
 */
class BookingService
{
    /**
     * Pricing snapshot for the requested stay. Reads `rooms.price` as the
     * authoritative current rate.
     *
     * @return array{room_id:int,room_title:string,nightly_rate:float,nights:int,total:float,currency:string}
     */
    public function priceFor(int $roomId, string $checkIn, string $checkOut): array
    {
        [$ci, $co, $nights] = $this->normalizeDates($checkIn, $checkOut);
        /** @var Room $room */
        $room = Room::query()->where('is_active', true)->findOrFail($roomId);

        $rate  = (float) $room->price;
        $total = round($rate * $nights, 2);

        return [
            'room_id'      => $room->id,
            'room_title'   => $room->room_title,
            'nightly_rate' => $rate,
            'nights'       => $nights,
            'total'        => $total,
            'currency'     => config('booking.currency', 'USD'),
            'check_in'     => $ci->toDateString(),
            'check_out'    => $co->toDateString(),
        ];
    }

    /**
     * Availability across all (or filtered) rooms.
     *
     * @return array<int,array<string,mixed>>
     */
    public function availability(
        string $checkIn,
        string $checkOut,
        ?int $guests = null,
        ?string $roomType = null,
        ?float $maxPrice = null
    ): array {
        [$ci, $co, $nights] = $this->normalizeDates($checkIn, $checkOut);

        $query = Room::query()->where('is_active', true);
        if ($guests !== null) {
            $query->where('capacity', '>=', $guests);
        }
        if ($roomType) {
            $query->where('room_type', $roomType);
        }
        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
        }

        $results = [];
        foreach ($query->get() as $room) {
            $available = $room->availableUnitsBetween($ci->toDateString(), $co->toDateString());
            $results[] = [
                'room_id'         => $room->id,
                'room_title'      => $room->room_title,
                'room_type'       => $room->room_type,
                'capacity'        => $room->capacity,
                'nightly_rate'    => (float) $room->price,
                'currency'        => config('booking.currency', 'USD'),
                'units_available' => $available,
                'is_available'    => $available > 0,
                'nights'          => $nights,
                'total_estimate'  => round((float) $room->price * $nights, 2),
                'amenities'       => $room->amenities ?? [],
                'description'     => $room->description,
            ];
        }
        return $results;
    }

    /**
     * Create a booking transactionally and idempotently. If the same
     * `idempotency_key` was already used we return the existing booking
     * untouched (HTTP-style idempotency).
     *
     * @param  array{room_id:int,guest_name:string,guest_email:string,guest_phone?:?string,check_in:string,check_out:string,guests?:int,payment_token?:?string,source?:string,user_id?:?int}  $data
     */
    public function createBooking(array $data, ?string $idempotencyKey = null): Booking
    {
        if ($idempotencyKey) {
            $existing = Booking::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        [$ci, $co, $nights] = $this->normalizeDates($data['check_in'], $data['check_out']);
        $guests = (int) ($data['guests'] ?? 1);

        if ($guests < 1) {
            throw new InvalidArgumentException('guests must be >= 1');
        }
        if (empty($data['guest_name']) || empty($data['guest_email'])) {
            throw new InvalidArgumentException('guest_name and guest_email are required');
        }
        if (! filter_var($data['guest_email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('guest_email must be a valid email');
        }

        return DB::transaction(function () use ($data, $ci, $co, $nights, $guests, $idempotencyKey) {
            // Re-check idempotency inside the transaction.
            if ($idempotencyKey) {
                $existing = Booking::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }
            }

            /** @var Room $room */
            $room = Room::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($data['room_id']);

            if ($guests > $room->capacity) {
                throw new InvalidArgumentException("Room only fits {$room->capacity} guests, requested {$guests}.");
            }

            $booked = (int) Booking::query()
                ->where('room_id', $room->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('check_in', '<', $co->toDateString())
                ->where('check_out', '>', $ci->toDateString())
                ->lockForUpdate()
                ->count();

            if ($booked >= $room->total_units) {
                throw new RuntimeException('No units available for that room on those dates.');
            }

            $rate  = (float) $room->price;
            $total = round($rate * $nights, 2);

            // Sanitize payment token to a short fingerprint — we never persist real card data.
            $paymentToken = $data['payment_token'] ?? null;
            if ($paymentToken) {
                $paymentToken = 'tok_' . substr(hash('sha256', $paymentToken), 0, 16);
            }

            $booking = Booking::create([
                'idempotency_key' => $idempotencyKey,
                'room_id'         => $room->id,
                'user_id'         => $data['user_id'] ?? null,
                'guest_name'      => $data['guest_name'],
                'guest_email'     => $data['guest_email'],
                'guest_phone'     => $data['guest_phone'] ?? null,
                'check_in'        => $ci->toDateString(),
                'check_out'       => $co->toDateString(),
                'guests'          => $guests,
                'nightly_rate'    => $rate,
                'nights'          => $nights,
                'total_amount'    => $total,
                'currency'        => config('booking.currency', 'USD'),
                'status'          => Booking::STATUS_CONFIRMED, // demo: auto-confirm
                'payment_token'   => $paymentToken,
                'payment_status'  => $paymentToken ? 'authorized' : 'unpaid',
                'source'          => $data['source'] ?? 'web',
            ]);

            Audit::log(
                'booking.created',
                actorType: $data['source'] ?? 'web',
                actorId: isset($data['user_id']) ? (string) $data['user_id'] : null,
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: [
                    'reference'    => $booking->reference,
                    'room_id'      => $booking->room_id,
                    'check_in'     => $booking->check_in->toDateString(),
                    'check_out'    => $booking->check_out->toDateString(),
                    'nights'       => $booking->nights,
                    'total_amount' => $booking->total_amount,
                    'guest_email'  => $booking->guest_email,
                    'guest_phone'  => $booking->guest_phone,
                ]
            );

            return $booking;
        });
    }

    public function cancelBooking(string $reference, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($reference, $reason) {
            /** @var Booking $booking */
            $booking = Booking::where('reference', $reference)->lockForUpdate()->firstOrFail();
            if ($booking->status === Booking::STATUS_CANCELLED) {
                return $booking;
            }
            $booking->status = Booking::STATUS_CANCELLED;
            $booking->save();

            Audit::log(
                'booking.cancelled',
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: ['reference' => $booking->reference, 'reason' => $reason]
            );

            return $booking;
        });
    }

    /**
     * @return array{0:Carbon,1:Carbon,2:int}
     */
    private function normalizeDates(string $checkIn, string $checkOut): array
    {
        try {
            $ci = Carbon::parse($checkIn)->startOfDay();
            $co = Carbon::parse($checkOut)->startOfDay();
        } catch (\Throwable) {
            throw new InvalidArgumentException('Invalid date format. Use YYYY-MM-DD.');
        }
        if ($co->lessThanOrEqualTo($ci)) {
            throw new InvalidArgumentException('check_out must be after check_in.');
        }
        if ($ci->lessThan(Carbon::today())) {
            throw new InvalidArgumentException('check_in cannot be in the past.');
        }
        $nights = (int) $ci->diffInDays($co);
        if ($nights < 1) {
            throw new InvalidArgumentException('Stay must be at least 1 night.');
        }
        return [$ci, $co, $nights];
    }
}
