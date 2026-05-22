<?php

namespace Tests\Unit;

use App\Support\Pii;
use PHPUnit\Framework\TestCase;

class PiiTest extends TestCase
{
    public function test_email_masking(): void
    {
        $this->assertSame('a*a@example.com', Pii::maskEmail('ada@example.com'));
        $this->assertSame('**@example.com',  Pii::maskEmail('ab@example.com'));
        $this->assertNull(Pii::maskEmail(null));
    }

    public function test_phone_masking_keeps_last_4(): void
    {
        $this->assertSame('*******1234', Pii::maskPhone('+1 555 555 1234'));
    }

    public function test_scrub_masks_sensitive_keys(): void
    {
        $scrubbed = Pii::scrub([
            'guest_email'  => 'foo@example.com',
            'guest_phone'  => '+1 555 555 1234',
            'payment_token'=> 'tok_secret_value_1234',
            'password'     => 'hunter2',
            'token'        => 'abc',
            'nested' => ['email' => 'bar@example.com'],
        ]);
        $this->assertSame('f*o@example.com', $scrubbed['guest_email']);
        $this->assertStringEndsWith('1234', $scrubbed['guest_phone']);
        $this->assertStringStartsWith('tok_', $scrubbed['payment_token']);
        $this->assertNotSame('tok_secret_value_1234', $scrubbed['payment_token']);
        $this->assertSame('[REDACTED]', $scrubbed['password']);
        $this->assertSame('[REDACTED]', $scrubbed['token']);
        $this->assertSame('b*r@example.com', $scrubbed['nested']['email']);
    }
}
