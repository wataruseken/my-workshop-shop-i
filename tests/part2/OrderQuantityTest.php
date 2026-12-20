<?php
declare(strict_types=1);

require_once __DIR__ . '/WorkshopOrderTestCase.php';

final class OrderQuantityTest extends WorkshopOrderTestCase
{
    public function testSameProductCanBeOrderedTenTimes(): void
    {
        $order = $this->placeOrder([1 => 10]);

        self::assertSame(
            10,
            (int) query('SELECT quantity FROM order_items WHERE order_id=? AND product_id=1', [$order['id']])->fetchColumn(),
        );
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
    }

    public function testDifferentProductsCanEachBeOrderedTenTimesInOneOrder(): void
    {
        $order = $this->placeOrder([1 => 10, 2 => 10]);

        self::assertSame(1, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
        self::assertSame(10, (int) query('SELECT quantity FROM order_items WHERE order_id=? AND product_id=1', [$order['id']])->fetchColumn());
        self::assertSame(10, (int) query('SELECT quantity FROM order_items WHERE order_id=? AND product_id=2', [$order['id']])->fetchColumn());
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        self::assertSame(20, (int) query('SELECT stock FROM products WHERE id=2')->fetchColumn());
    }

    public function testSameProductCannotBeOrderedMoreThanTenTimes(): void
    {
        try {
            $this->placeOrder([1 => 11]);
            self::fail('11点の注文は拒否される必要があります。');
        } catch (DomainException) {
        }

        self::assertSame(50, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
    }

    public function testInsufficientStockDoesNotCreateAnOrderOrChangeStock(): void
    {
        query('UPDATE products SET stock=3 WHERE id=1');

        try {
            $this->placeOrder([1 => 4]);
            self::fail('在庫を超える注文は拒否される必要があります。');
        } catch (DomainException) {
        }

        self::assertSame(3, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn());
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
    }
}
