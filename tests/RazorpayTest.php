<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Razorpay;
use PHPUnit\Framework\TestCase;

final class RazorpayTest extends TestCase
{
    public function testAcceptsOnlyTheCorrectPaymentSignature(): void
    {
        $razorpay = new Razorpay('key', 'secret', 'hook');
        $good = hash_hmac('sha256', 'order_1|pay_1', 'secret');

        self::assertTrue($razorpay->isValidPayment('order_1', 'pay_1', $good));
        self::assertFalse($razorpay->isValidPayment('order_2', 'pay_1', $good));
        self::assertFalse($razorpay->isValidPayment('order_1', 'pay_1', 'fake'));
    }

    public function testRejectsEverythingWhenNoSecretIsSet(): void
    {
        $razorpay = new Razorpay('', '', '');

        self::assertFalse($razorpay->isValidPayment('o', 'p', hash_hmac('sha256', 'o|p', '')));
        self::assertFalse($razorpay->isValidWebhook('{}', hash_hmac('sha256', '{}', '')));
    }
}
