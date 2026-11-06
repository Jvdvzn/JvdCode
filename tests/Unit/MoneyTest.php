<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_formats_toman_with_persian_digits_and_separator(): void
    {
        $this->assertSame('۱٬۲۵۰٬۰۰۰', Money::format(1_250_000));
        $this->assertSame('۰', Money::format(0));
    }

    public function test_it_formats_latin_for_machine_readable_output(): void
    {
        $this->assertSame('1,250,000', Money::formatLatin(1_250_000));
    }

    public function test_it_appends_the_currency_unit(): void
    {
        $this->assertSame('۹۵۰٬۰۰۰ تومان', Money::withUnit(950_000));
    }

    public function test_it_compacts_large_amounts(): void
    {
        $this->assertStringContainsString('میلیون', Money::compact(2_500_000));
        $this->assertStringContainsString('میلیارد', Money::compact(3_000_000_000));
        $this->assertSame('۹٬۵۰۰', Money::compact(9_500));
    }

    public function test_it_converts_between_rial_and_toman(): void
    {
        $this->assertSame(1_250_000, Money::rialToToman(12_500_000));
        $this->assertSame(12_500_000, Money::tomanToRial(1_250_000));
    }
}
