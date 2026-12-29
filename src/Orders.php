<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use PDO;
use Throwable;

final class Orders
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Creates an order and reduces the stock in ONE transaction.
     * If any step fails, everything is undone.
     *
     * @param array<int, int> $items variant id => quantity
     * @return array the saved order
     */
    public function place(array $customer, array $items, string $method): array
    {
        if ($items === [] || min($items) < 1) {
            throw new InvalidArgumentException('The cart is empty.');
        }

        // Always lock rows in the same order. This makes deadlocks unlikely.
        ksort($items);
        $this->db->beginTransaction();

        try {
            $subtotal = 0;
            $prices = [];

            foreach ($items as $variantId => $quantity) {
                $prices[$variantId] = $this->takeStock($variantId, $quantity);
                $subtotal += $prices[$variantId] * $quantity;
            }

            $shipping = Cart::shipping($subtotal);
            $token = bin2hex(random_bytes(16));

            $this->db->prepare(
                'INSERT INTO orders (token, customer_name, phone, address, pincode,
                                     payment_method, status, shipping_paise, total_paise)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $token, $customer['name'], $customer['phone'], $customer['address'], $customer['pincode'],
                $method, $method === 'cod' ? 'placed' : 'pending', $shipping, $subtotal + $shipping,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $insert = $this->db->prepare(
                'INSERT INTO order_items (order_id, variant_id, quantity, price_paise) VALUES (?, ?, ?, ?)'
            );
            foreach ($items as $variantId => $quantity) {
                $insert->execute([$orderId, $variantId, $quantity, $prices[$variantId]]);
            }

            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        return $this->findByToken($token);
    }

    /**
     * Checks and reduces the stock in one UPDATE, so two people
     * can never buy the same last bag. Returns the current price.
     */
    private function takeStock(int $variantId, int $quantity): int
    {
        $update = $this->db->prepare(
            'UPDATE variants SET stock = stock - ? WHERE id = ? AND stock >= ?'
        );
        $update->execute([$quantity, $variantId, $quantity]);

        if ($update->rowCount() === 0) {
            throw new OutOfStock('One of your bags just sold out. Please check your cart.');
        }

        $price = $this->db->prepare(
            'SELECT p.price_paise FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?'
        );
        $price->execute([$variantId]);

        return (int) $price->fetchColumn();
    }

    /** The token is long and random, so nobody can guess another customer's order. */
    public function findByToken(string $token): ?array
    {
        $query = $this->db->prepare('SELECT * FROM orders WHERE token = ?');
        $query->execute([$token]);
        $order = $query->fetch();

        if (!$order) {
            return null;
        }

        $query = $this->db->prepare(
            'SELECT i.quantity, i.price_paise, v.colour, p.name
             FROM order_items i
             JOIN variants v ON v.id = i.variant_id
             JOIN products p ON p.id = v.product_id
             WHERE i.order_id = ?'
        );
        $query->execute([$order['id']]);
        $order['items'] = $query->fetchAll();

        return $order;
    }

    public function setRazorpayId(int $orderId, string $razorpayId): void
    {
        $this->db->prepare('UPDATE orders SET razorpay_order_id = ? WHERE id = ?')
            ->execute([$razorpayId, $orderId]);
    }

    /**
     * Safe to call many times. Only a pending order becomes paid.
     * If the order was already cancelled, the money must be returned.
     */
    public function markPaid(string $razorpayId): void
    {
        $this->db->prepare(
            "UPDATE orders
             SET status = CASE status WHEN 'pending' THEN 'paid' ELSE 'refund_due' END
             WHERE razorpay_order_id = ? AND status IN ('pending', 'cancelled')"
        )->execute([$razorpayId]);
    }

    /** Returns true only the first time an event id is seen. */
    public function isNewEvent(string $eventId): bool
    {
        $insert = $this->db->prepare('INSERT IGNORE INTO webhook_events (event_id) VALUES (?)');
        $insert->execute([$eventId]);

        return $insert->rowCount() === 1;
    }

    /** Cancels online orders that were not paid in time and returns their stock. */
    public function releaseUnpaid(int $minutes): int
    {
        $query = $this->db->prepare(
            "SELECT id FROM orders
             WHERE status = 'pending' AND created_at < NOW() - INTERVAL ? MINUTE"
        );
        $query->execute([$minutes]);
        $released = 0;

        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $orderId) {
            $released += $this->cancel((int) $orderId) ? 1 : 0;
        }

        return $released;
    }

    public function cancel(int $orderId): bool
    {
        $this->db->beginTransaction();

        try {
            $update = $this->db->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'"
            );
            $update->execute([$orderId]);
            $cancelled = $update->rowCount() === 1;

            if ($cancelled) {
                $this->db->prepare(
                    'UPDATE variants v
                     JOIN order_items i ON i.variant_id = v.id
                     SET v.stock = v.stock + i.quantity
                     WHERE i.order_id = ?'
                )->execute([$orderId]);
            }

            $this->db->commit();

            return $cancelled;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
