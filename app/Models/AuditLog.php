<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'action', 'actor_type', 'actor_id',
        'subject_type', 'subject_id', 'ip', 'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    /**
     * Disable updated_at — audit logs are append-only.
     */
    public function setUpdatedAtAttribute($value): void
    {
        // no-op
    }
}
