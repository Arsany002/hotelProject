<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'reference', 'idempotency_key', 'room_id', 'user_id',
        'guest_name', 'guest_email', 'guest_phone',
        'check_in', 'check_out', 'guests',
        'nightly_rate', 'nights', 'total_amount', 'currency',
        'status', 'payment_token', 'payment_status', 'source', 'metadata',
    ];

    protected $casts = [
        'check_in'     => 'date',
        'check_out'    => 'date',
        'guests'       => 'integer',
        'nights'       => 'integer',
        'nightly_rate' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'metadata'     => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->reference)) {
                $booking->reference = (string) Str::uuid();
            }
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
