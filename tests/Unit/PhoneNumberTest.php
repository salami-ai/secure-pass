<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use Tests\TestCase;

class PhoneNumberTest extends TestCase
{
    public function test_it_prefixes_local_nigerian_numbers_for_whatsapp(): void
    {
        $this->assertSame('2348091234567', PhoneNumber::forWhatsApp('0809 123 4567'));
        $this->assertSame('2348091234567', PhoneNumber::forWhatsApp('8091234567'));
        $this->assertSame('2348091234567', PhoneNumber::forWhatsApp('+234 809 123 4567'));
        $this->assertSame('2348091234567', PhoneNumber::forWhatsApp('2348091234567'));
        $this->assertSame('+2348091234567', PhoneNumber::toE164('08091234567'));
    }
}
