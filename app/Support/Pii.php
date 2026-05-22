<?php

namespace App\Support;

/**
 * Minimal helpers for masking PII before it ever reaches logs or audit payloads.
 *
 * Anything that could identify a person (email, phone, payment token) is
 * redacted to a fingerprint such as "j***e@example.com" so support staff can
 * correlate without exposing the raw value.
 */
final class Pii
{
    public static function maskEmail(?string $email): ?string
    {
        if (! $email) {
            return $email;
        }
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return self::maskGeneric($email);
        }
        [$local, $domain] = $parts;
        $maskedLocal = strlen($local) <= 2
            ? str_repeat('*', strlen($local))
            : substr($local, 0, 1) . str_repeat('*', max(1, strlen($local) - 2)) . substr($local, -1);

        return $maskedLocal . '@' . $domain;
    }

    public static function maskPhone(?string $phone): ?string
    {
        if (! $phone) {
            return $phone;
        }
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($digits) <= 4) {
            return str_repeat('*', strlen($digits));
        }
        return str_repeat('*', strlen($digits) - 4) . substr($digits, -4);
    }

    public static function maskGeneric(?string $value, int $keep = 2): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        $len = strlen($value);
        if ($len <= $keep * 2) {
            return str_repeat('*', $len);
        }
        return substr($value, 0, $keep) . str_repeat('*', $len - ($keep * 2)) . substr($value, -$keep);
    }

    /**
     * Returns a copy of the payload with known sensitive keys masked.
     * NEVER stores: raw payment tokens, full credit-card numbers, CVVs.
     */
    public static function scrub(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $lk = strtolower((string) $key);
            if (is_array($value)) {
                $payload[$key] = self::scrub($value);
                continue;
            }
            if ($value === null) {
                continue;
            }
            if (str_contains($lk, 'email')) {
                $payload[$key] = self::maskEmail((string) $value);
            } elseif (str_contains($lk, 'phone')) {
                $payload[$key] = self::maskPhone((string) $value);
            } elseif (in_array($lk, ['password', 'token', 'cvv', 'card_number', 'pan'], true)) {
                $payload[$key] = '[REDACTED]';
            } elseif (str_contains($lk, 'payment') && str_contains($lk, 'token')) {
                $payload[$key] = self::maskGeneric((string) $value, 4);
            }
        }
        return $payload;
    }
}
