<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_and_computes_exact_decimal_amounts(): void
    {
        $this->assertSame(1250050, Money::toCents('12500.50'));
        $this->assertSame(-10005, Money::toCents('-100.05'));
        $this->assertSame('12500.50', Money::fromCents(1250050));
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('999999999999.99', Money::add('999999999999.00', '0.99'));
        $this->assertSame('-50.25', Money::subtract('100.00', '150.25'));
    }

    public function test_it_formats_cop_amounts(): void
    {
        $this->assertSame('$ 1.250.000', Money::format('1250000.00', 'COP'));
        $this->assertSame('$ 1.250.000,50', Money::format('1250000.50', 'COP'));
        $this->assertSame('-$ 50.000', Money::format('-50000.00', 'COP'));
    }

    public function test_it_rejects_invalid_decimal_strings(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents('12.345');
    }
}
