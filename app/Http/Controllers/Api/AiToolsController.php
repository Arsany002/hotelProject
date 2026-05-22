<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Internal endpoints called by the Python AI microservice as "tools" during
 * Gemini function calling. All routes here are protected by the
 * `service.token` middleware so only the AI service can invoke them.
 *
 * Each endpoint returns a small JSON envelope `{ ok, data?, error? }` that the
 * microservice can pass straight back to the model as the tool result.
 */
class AiToolsController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function searchRooms(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query'       => 'nullable|string|max:200',
            'room_type'   => 'nullable|string|in:single,double,suite,deluxe',
            'max_price'   => 'nullable|numeric|min:0',
            'min_capacity'=> 'nullable|integer|min:1',
            'limit'       => 'nullable|integer|min:1|max:50',
        ]);

        $q = Room::query()->where('is_active', true);
        if (! empty($data['room_type']))   $q->where('room_type', $data['room_type']);
        if (! empty($data['max_price']))   $q->where('price', '<=', $data['max_price']);
        if (! empty($data['min_capacity']))$q->where('capacity', '>=', $data['min_capacity']);
        if (! empty($data['query'])) {
            $term = '%' . $data['query'] . '%';
            $q->where(function ($w) use ($term) {
                $w->where('room_title', 'like', $term)
                  ->orWhere('description', 'like', $term);
            });
        }
        $rooms = $q->limit($data['limit'] ?? 10)->get()->map(fn (Room $r) => [
            'room_id'     => $r->id,
            'room_title'  => $r->room_title,
            'room_type'   => $r->room_type,
            'capacity'    => $r->capacity,
            'price'       => (float) $r->price,
            'currency'    => config('booking.currency', 'USD'),
            'amenities'   => $r->amenities ?? [],
            'description' => $r->description,
        ]);

        return response()->json(['ok' => true, 'data' => ['rooms' => $rooms]]);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'check_in'  => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'guests'    => 'nullable|integer|min:1|max:10',
            'room_type' => 'nullable|string|in:single,double,suite,deluxe',
            'max_price' => 'nullable|numeric|min:0',
        ]);

        try {
            $rows = $this->bookings->availability(
                $data['check_in'],
                $data['check_out'],
                $data['guests']    ?? null,
                $data['room_type'] ?? null,
                $data['max_price'] ?? null,
            );
            return response()->json(['ok' => true, 'data' => ['results' => $rows]]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function price(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id'   => 'required|integer|exists:rooms,id',
            'check_in'  => 'required|date',
            'check_out' => 'required|date|after:check_in',
        ]);

        try {
            return response()->json([
                'ok'   => true,
                'data' => $this->bookings->priceFor($data['room_id'], $data['check_in'], $data['check_out']),
            ]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function createBooking(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id'       => 'required|integer|exists:rooms,id',
            'guest_name'    => 'required|string|max:120',
            'guest_email'   => 'required|email|max:160',
            'guest_phone'   => 'nullable|string|max:40',
            'check_in'      => 'required|date',
            'check_out'     => 'required|date|after:check_in',
            'guests'        => 'nullable|integer|min:1|max:10',
            'payment_token' => 'nullable|string|max:200',
            'user_id'       => 'nullable|integer|exists:users,id',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        try {
            $booking = $this->bookings->createBooking(
                array_merge($data, ['source' => 'chatbot']),
                is_string($idempotencyKey) ? $idempotencyKey : null
            );

            return response()->json([
                'ok'   => true,
                'data' => [
                    'reference'    => $booking->reference,
                    'status'       => $booking->status,
                    'room_id'      => $booking->room_id,
                    'check_in'     => $booking->check_in->toDateString(),
                    'check_out'    => $booking->check_out->toDateString(),
                    'nights'       => $booking->nights,
                    'nightly_rate' => (float) $booking->nightly_rate,
                    'total_amount' => (float) $booking->total_amount,
                    'currency'     => $booking->currency,
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Audit::log('booking.failed', actorType: 'chatbot', payload: ['error' => $e->getMessage()]);
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 409);
        }
    }

    public function lookupBooking(Request $request, string $reference): JsonResponse
    {
        $booking = Booking::where('reference', $reference)->first();
        if (! $booking) {
            return response()->json(['ok' => false, 'error' => 'Booking not found.'], 404);
        }
        return response()->json(['ok' => true, 'data' => [
            'reference'    => $booking->reference,
            'status'       => $booking->status,
            'room_id'      => $booking->room_id,
            'check_in'     => $booking->check_in->toDateString(),
            'check_out'    => $booking->check_out->toDateString(),
            'nights'       => $booking->nights,
            'total_amount' => (float) $booking->total_amount,
            'currency'     => $booking->currency,
        ]]);
    }
}
