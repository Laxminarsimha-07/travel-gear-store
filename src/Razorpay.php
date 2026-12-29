<?php

declare(strict_types=1);

namespace App;

/** Talks to Razorpay. Use test keys only in this project. */
final class Razorpay
{
    public function __construct(
        private string $keyId,
        private string $keySecret,
        private string $webhookSecret
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            config('RAZORPAY_KEY_ID'),
            config('RAZORPAY_KEY_SECRET'),
            config('RAZORPAY_WEBHOOK_SECRET')
        );
    }

    public function isEnabled(): bool
    {
        return $this->keyId !== '' && $this->keySecret !== '';
    }

    public function keyId(): string
    {
        return $this->keyId;
    }

    /** Creates an order at Razorpay and returns its id. */
    public function createOrder(int $amountPaise, string $receipt): string
    {
        $request = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($request, [
            CURLOPT_USERPWD => $this->keyId . ':' . $this->keySecret,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => $receipt,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        $order = is_string($response) ? json_decode($response, true) : null;

        if ($status !== 200 || empty($order['id'])) {
            throw new PaymentUnavailable("Razorpay order failed with status $status");
        }

        return $order['id'];
    }

    /** Checks that the payment result really came from Razorpay. */
    public function isValidPayment(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $this->keySecret);

        return $this->keySecret !== '' && hash_equals($expected, $signature);
    }

    /** $body must be the raw request body, before json_decode. */
    public function isValidWebhook(string $body, string $signature): bool
    {
        $expected = hash_hmac('sha256', $body, $this->webhookSecret);

        return $this->webhookSecret !== '' && hash_equals($expected, $signature);
    }
}
