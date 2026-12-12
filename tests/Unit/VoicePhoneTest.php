<?php

namespace Tests\Unit;

use Modules\CRM\Support\VoicePhone;
use PHPUnit\Framework\TestCase;

final class VoicePhoneTest extends TestCase
{
    public function test_exact_number_normalization(): void
    {
        foreach (['۰۹۱۲ ۰۰۰ ۰۰۰۰','+98 912-000-0000','٠٠٩٨٩١٢٠٠٠٠٠٠٠','9120000000','989120000000'] as $value) {
            $this->assertSame('09120000000', VoicePhone::canonical($value));
        }
        $this->assertSame('02100000000', VoicePhone::canonical('(۰۲۱) ۰۰۰۰-۰۰۰۰'));
        $this->assertContains('+989120000000', VoicePhone::variants('09120000000'));
    }

    public function test_partial_invalid_or_multiple_numbers_never_match(): void
    {
        foreach (['', '00000000000', '0912', '09120000000 or 09120000001', 'x09120000000', '0912%000000', '+12025550100'] as $value) {
            $this->assertNull(VoicePhone::canonical($value));
        }
    }
}
