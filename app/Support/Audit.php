<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

/**
 * Lightweight wrapper that writes to the `audit_logs` table AND to the
 * application log channel. PII is scrubbed before either sink sees it.
 */
final class Audit
{
    public static function log(
        string $action,
        ?string $actorType = null,
        ?string $actorId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $payload = []
    ): void {
        $scrubbed = Pii::scrub($payload);

        try {
            AuditLog::create([
                'action'       => $action,
                'actor_type'   => $actorType,
                'actor_id'     => $actorId,
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'ip'           => self::clientIp(),
                'payload'      => $scrubbed,
            ]);
        } catch (Throwable $e) {
            // Never let audit writing break a real request.
            Log::warning('audit_log_failed', ['action' => $action, 'error' => $e->getMessage()]);
        }

        Log::info("audit.$action", [
            'actor_type'   => $actorType,
            'actor_id'     => $actorId,
            'subject_type' => $subjectType,
            'subject_id'   => $subjectId,
            'payload'      => $scrubbed,
        ]);
    }

    private static function clientIp(): ?string
    {
        try {
            return Request::ip();
        } catch (Throwable) {
            return null;
        }
    }
}
