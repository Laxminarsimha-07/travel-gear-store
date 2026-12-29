<?php
$subtotal = array_sum(array_column($lines, 'line_paise'));
$shipping = App\Cart::shipping($subtotal);
?>
<dl class="totals">
    <div><dt>Bags</dt><dd><?= rupees($subtotal) ?></dd></div>
    <div><dt>Delivery</dt><dd><?= $shipping === 0 ? 'Free' : rupees($shipping) ?></dd></div>
    <div class="total"><dt>Total</dt><dd><?= rupees($subtotal + $shipping) ?></dd></div>
</dl>
