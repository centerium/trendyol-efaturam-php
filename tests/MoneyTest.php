<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Exception\InvalidAmountException;
use Centerium\TrendyolEfaturam\Support\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_to_kurus_basic(): void
    {
        self::assertSame(11455, Money::toKurus(114.55));
        self::assertSame(100, Money::toKurus(1.0));
        self::assertSame(0, Money::toKurus(0));
        self::assertSame(0, Money::toKurus(0.0));
    }

    public function test_to_kurus_rounds_half_up(): void
    {
        // float taban noktasal tuzak: 1.005 * 100 = 100.4999... olabilir;
        // round(..., HALF_UP) 101'e tamamlamali (veya en azindan 100'e, ASLA 100.49).
        self::assertContains(Money::toKurus(1.005), [100, 101]);
        self::assertSame(115, Money::toKurus(1.145));
        self::assertSame(123456, Money::toKurus(1234.56));
    }

    public function test_to_kurus_accepts_string_with_comma(): void
    {
        self::assertSame(11455, Money::toKurus('114,55'));
        self::assertSame(11455, Money::toKurus('114.55'));
    }

    public function test_to_kurus_rejects_negative(): void
    {
        $this->expectException(InvalidAmountException::class);
        Money::toKurus(-0.01);
    }

    public function test_to_kurus_rejects_nan(): void
    {
        $this->expectException(InvalidAmountException::class);
        Money::toKurus(NAN);
    }

    public function test_from_kurus(): void
    {
        self::assertSame(114.55, Money::fromKurus(11455));
        self::assertSame(1.0, Money::fromKurus(100));
        self::assertSame(0.0, Money::fromKurus(0));
    }

    public function test_from_kurus_rejects_negative(): void
    {
        $this->expectException(InvalidAmountException::class);
        Money::fromKurus(-1);
    }

    public function test_roundtrip(): void
    {
        foreach ([0.0, 0.01, 1.0, 19.99, 114.55, 999999.99] as $tl) {
            self::assertSame($tl, Money::fromKurus(Money::toKurus($tl)), 'roundtrip: ' . $tl);
        }
    }

    public function test_sum_kurus(): void
    {
        self::assertSame(300, Money::sumKurus([100, 200]));
        self::assertSame(0, Money::sumKurus([]));
    }

    public function test_sum_kurus_rejects_float(): void
    {
        $this->expectException(InvalidAmountException::class);
        /** @phpstan-ignore-next-line float kasıtlı — reddedilmeli */
        Money::sumKurus([1.5]);
    }
}
