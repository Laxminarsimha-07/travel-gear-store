<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Database;
use App\Orders;
use App\OutOfStock;
use PHPUnit\Framework\TestCase;

/** Needs the database from database/schema.sql. It changes stock and orders. */
final class OrdersTest extends TestCase
{
    private const CUSTOMER = ['name' => 'Asha', 'phone' => '9876543210', 'address' => '12 Lake Road, Tirupati', 'pincode' => '517501'];

    private PDO $db;
    private Orders $orders;

    protected function setUp(): void
    {
        $this->db = Database::connect();
        $this->orders = new Orders($this->db);
        $this->db->exec('UPDATE variants SET stock = 2 WHERE id IN (1, 8)');
    }

    private function stock(int $variantId): int
    {
        return (int) $this->db->query("SELECT stock FROM variants WHERE id = $variantId")->fetchColumn();
    }

    public function testOrderReducesStockAndAddsTheTotal(): void
    {
        $order = $this->orders->place(self::CUSTOMER, [8 => 1], 'cod');

        self::assertSame('placed', $order['status']);
        self::assertSame(79900 + 6000, $order['total_paise']);
        self::assertSame(1, $this->stock(8));
    }

    public function testOneMissingBagUndoesTheWholeOrder(): void
    {
        try {
            $this->orders->place(self::CUSTOMER, [1 => 1, 8 => 3], 'cod');
            self::fail('The order should not be possible.');
        } catch (OutOfStock) {
            self::assertSame(2, $this->stock(1));
            self::assertSame(2, $this->stock(8));
        }
    }

    public function testPaymentIsCountedOnlyOnce(): void
    {
        $order = $this->orders->place(self::CUSTOMER, [1 => 1], 'online');
        $id = 'order_' . $order['token'];
        $this->orders->setRazorpayId($order['id'], $id);
        $this->orders->markPaid($id);
        $this->orders->markPaid($id);

        self::assertSame('paid', $this->orders->findByToken($order['token'])['status']);
        self::assertFalse($this->orders->cancel($order['id']));
    }

    public function testUnpaidOrderReturnsStockAndLatePaymentNeedsRefund(): void
    {
        $order = $this->orders->place(self::CUSTOMER, [1 => 2], 'online');
        $id = 'order_' . $order['token'];
        $this->orders->setRazorpayId($order['id'], $id);
        $this->db->exec("UPDATE orders SET created_at = NOW() - INTERVAL 31 MINUTE WHERE id = {$order['id']}");
        $this->orders->releaseUnpaid(30);

        self::assertSame(2, $this->stock(1));

        $this->orders->markPaid($id);
        self::assertSame('refund_due', $this->orders->findByToken($order['token'])['status']);
    }

    public function testSameWebhookEventIsNewOnlyOnce(): void
    {
        $event = bin2hex(random_bytes(8));

        self::assertTrue($this->orders->isNewEvent($event));
        self::assertFalse($this->orders->isNewEvent($event));
    }
}
