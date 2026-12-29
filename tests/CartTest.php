<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Cart;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    public function testAddingTheSameBagIncreasesTheQuantity(): void
    {
        $items = [];
        $cart = new Cart($items);
        $cart->add(1, 1);
        $cart->add(1, 2);

        self::assertSame([1 => 3], $cart->items());
    }

    public function testQuantityHasALimit(): void
    {
        $items = [];
        $cart = new Cart($items);
        $cart->add(1, 500);

        self::assertSame(Cart::MAX_PER_ITEM, $cart->count());
    }

    public function testZeroRemovesTheBag(): void
    {
        $items = [1 => 2];
        $cart = new Cart($items);
        $cart->set(1, 0);

        self::assertSame([], $cart->items());
    }

    public function testShippingIsFreeFrom999Rupees(): void
    {
        self::assertSame(6000, Cart::shipping(99800));
        self::assertSame(0, Cart::shipping(99900));
    }

    public function testRupeesUseIndianCommas(): void
    {
        self::assertSame('₹499', rupees(49900));
        self::assertSame('₹1,899', rupees(189900));
        self::assertSame('₹12,34,567.50', rupees(123456750));
    }
}
