<?php
declare(strict_types=1);

require_once __DIR__ . '/WorkshopOrderTestCase.php';

final class OrderDetailTest extends WorkshopOrderTestCase
{
    private static string|false $previousStorage;
    private static string $webStorage;

    public static function setUpBeforeClass(): void
    {
        self::$previousStorage = getenv('APP_STORAGE_DIR');
        self::$webStorage = sys_get_temp_dir() . '/workshop-order-detail-' . bin2hex(random_bytes(8));
        putenv('APP_STORAGE_DIR=' . self::$webStorage);
        require_once __DIR__ . '/../../src/web.php';
        require_once __DIR__ . '/../../src/order-detail.php';
    }

    public static function tearDownAfterClass(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $sessionDirectory = self::$webStorage . '/sessions';
        foreach (glob($sessionDirectory . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        if (is_dir($sessionDirectory)) {
            rmdir($sessionDirectory);
        }
        if (is_dir(self::$webStorage)) {
            rmdir(self::$webStorage);
        }
        putenv(
            self::$previousStorage === false
                ? 'APP_STORAGE_DIR'
                : 'APP_STORAGE_DIR=' . self::$previousStorage,
        );
    }

    public function testOnlySampleOrderOwnerCanOpenItAndTagsAreLiteral(): void
    {
        $archive = workshopOrderArchive();
        $owner = ['id' => 2, 'email' => $archive['accounts'][2], 'name' => '会員B'];
        $otherMember = ['id' => 1, 'email' => $archive['accounts'][1], 'name' => '会員A'];

        $order = loadOrderDetail($owner, 2);

        self::assertNotNull($order);
        self::assertSame(
            '&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;',
            orderNoteHtml($order['note']),
        );
        self::assertNull(loadOrderDetail($otherMember, 2));
    }

    public function testOnlyNewOrderOwnerCanOpenItAndTagsAreLiteral(): void
    {
        $archive = workshopOrderArchive();
        $owner = ['id' => 1, 'email' => $archive['accounts'][1], 'name' => '会員A'];
        $otherMember = ['id' => 2, 'email' => $archive['accounts'][2], 'name' => '会員B'];
        $cart = [1 => 1];
        $key = bin2hex(random_bytes(16));
        $note = '配送メモ <b>重要</b> </b>';
        $id = createOrder(1, $cart, $key, cartSignature(cartRows($cart)), '見本のお届け先', '', $note);

        $order = loadOrderDetail($owner, $id);

        self::assertNotNull($order);
        self::assertSame(
            '配送メモ &lt;b&gt;重要&lt;/b&gt; &lt;/b&gt;',
            orderNoteHtml($order['note']),
        );
        self::assertNull(loadOrderDetail($otherMember, $id));
    }
}
