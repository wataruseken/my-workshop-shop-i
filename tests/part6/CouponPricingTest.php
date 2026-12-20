<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/pricing.php';

final class CouponPricingTest extends TestCase
{
    public function testCouponDiscountExcludesAlcoholAndRoundsDown(): void
    {
        $rows = [
            ['tax_class' => '食品', 'unit' => 2160, 'quantity' => 1],
            ['tax_class' => '食品', 'unit' => 2592, 'quantity' => 1],
            ['tax_class' => 'お酒', 'unit' => 2200, 'quantity' => 1],
        ];

        self::assertSame(475, couponDiscount($rows, 'SANUKI10'));
    }

    public function testEmptyCouponHasNoDiscount(): void
    {
        self::assertSame(0, couponDiscount([], ''));
    }

    public function testUnknownCouponIsRejected(): void
    {
        $this->expectException(DomainException::class);
        couponDiscount([], 'UNKNOWN');
    }
}
