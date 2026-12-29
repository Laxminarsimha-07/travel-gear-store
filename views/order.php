<?php
$messages = [
    'placed' => ['Order placed', 'Pay ' . rupees($order['total_paise']) . ' in cash when your order arrives.'],
    'pending' => ['Waiting for payment', 'Your bags are kept for 30 minutes. Pay to confirm the order.'],
    'paid' => ['Payment received', 'Your order is confirmed.'],
    'cancelled' => ['Order cancelled', 'This order was not paid in time.'],
    'refund_due' => ['Refund on the way', 'Your payment came after the order was cancelled. We will return the money.'],
];
[$heading, $message] = $messages[$order['status']];
?>
<h1><?= $heading ?></h1>
<p><?= $message ?></p>

<?php if ($order['status'] === 'pending' && $order['razorpay_order_id'] && $razorpay->isEnabled()): ?>
    <form method="post" action="<?= e(url('/payment/verify')) ?>" id="pay-form"
        data-key="<?= e($razorpay->keyId()) ?>" data-order="<?= e($order['razorpay_order_id']) ?>" data-amount="<?= e($order['total_paise']) ?>">
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= e($order['token']) ?>">
        <input type="hidden" name="razorpay_payment_id">
        <input type="hidden" name="razorpay_signature">
        <button>Pay <?= rupees($order['total_paise']) ?></button>
    </form>
    <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
    <script src="<?= e(url('/pay.js')) ?>" defer></script>
<?php endif ?>

<section class="receipt">
    <h2>Order #<?= e($order['id']) ?></h2>
    <ul class="plain">
        <?php foreach ($order['items'] as $item): ?>
            <li><?= e($item['name']) ?>, <?= e($item['colour']) ?> × <?= e($item['quantity']) ?>: <?= rupees($item['price_paise'] * $item['quantity']) ?></li>
        <?php endforeach ?>
    </ul>
    <dl class="totals">
        <div><dt>Delivery</dt><dd><?= $order['shipping_paise'] === 0 ? 'Free' : rupees($order['shipping_paise']) ?></dd></div>
        <div class="total"><dt>Total</dt><dd><?= rupees($order['total_paise']) ?></dd></div>
    </dl>
    <h2>Delivery address</h2>
    <p><?= e($order['customer_name']) ?><br><?= e($order['address']) ?><br><?= e($order['pincode']) ?></p>
</section>
<p><a href="<?= e(url('/')) ?>">Continue shopping</a></p>
