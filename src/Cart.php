<?php

declare(strict_types=1);

namespace App;

/**
 * The cart keeps only variant ids and quantities in the session.
 * Prices are always read from the database, never from the browser.
 */
final class Cart
{
    public const MAX_PER_ITEM = 5;
    private const FREE_SHIPPING_FROM = 99900;
    private const SHIPPING_FEE = 6000;

    /** @param array<int, int> $items variant id => quantity */
    public function __construct(private array &$items)
    {
    }

    public function add(int $variantId, int $quantity): void
    {
        $this->set($variantId, ($this->items[$variantId] ?? 0) + max(1, $quantity));
    }

    public function set(int $variantId, int $quantity): void
    {
        if ($quantity < 1) {
            unset($this->items[$variantId]);
            return;
        }

        $this->items[$variantId] = min($quantity, self::MAX_PER_ITEM);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function items(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return array_sum($this->items);
    }

    /** Joins the cart with database rows and removes products that no longer exist. */
    public function lines(Products $products): array
    {
        $variants = $products->variants(array_keys($this->items));
        $lines = [];

        foreach ($this->items as $id => $quantity) {
            if (!isset($variants[$id])) {
                unset($this->items[$id]);
                continue;
            }
            $lines[] = $variants[$id] + [
                'quantity' => $quantity,
                'line_paise' => $variants[$id]['price_paise'] * $quantity,
            ];
        }

        return $lines;
    }

    public static function shipping(int $subtotalPaise): int
    {
        return $subtotalPaise >= self::FREE_SHIPPING_FROM ? 0 : self::SHIPPING_FEE;
    }
}
