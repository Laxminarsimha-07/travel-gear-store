<h1>Checkout</h1>

<?php if (isset($errors['form'])): ?><p class="alert" role="alert"><?= e($errors['form']) ?></p><?php endif ?>

<div class="checkout">
    <form method="post" action="<?= e(url('/checkout')) ?>" class="stack">
        <?= csrfField() ?>
        <?php
        $fields = [
            'name' => ['Full name', 'autocomplete="name" maxlength="100"'],
            'phone' => ['Mobile number', 'type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="10"'],
            'address' => ['Address', 'autocomplete="street-address" maxlength="300"'],
            'pincode' => ['Pincode', 'inputmode="numeric" autocomplete="postal-code" maxlength="6"'],
        ];
        foreach ($fields as $name => [$label, $attributes]): ?>
            <label><?= $label ?>
                <input name="<?= $name ?>" value="<?= e($customer[$name]) ?>" <?= $attributes ?> required
                    <?= isset($errors[$name]) ? "aria-invalid=\"true\" aria-describedby=\"$name-error\"" : '' ?>>
                <?php if (isset($errors[$name])): ?><span class="error" id="<?= $name ?>-error"><?= e($errors[$name]) ?></span><?php endif ?>
            </label>
        <?php endforeach ?>

        <fieldset>
            <legend>Payment</legend>
            <label class="colour"><input type="radio" name="payment" value="cod" <?= $payment === 'cod' ? 'checked' : '' ?>> Cash on delivery</label>
            <?php if ($onlineEnabled): ?>
                <label class="colour"><input type="radio" name="payment" value="online" <?= $payment === 'online' ? 'checked' : '' ?>> UPI or card (Razorpay test mode)</label>
            <?php endif ?>
        </fieldset>
        <button>Place order</button>
    </form>

    <aside>
        <h2>Your order</h2>
        <ul class="plain">
            <?php foreach ($lines as $line): ?>
                <li><?= e($line['name']) ?>, <?= e($line['colour']) ?> × <?= e($line['quantity']) ?></li>
            <?php endforeach ?>
        </ul>
        <?php require __DIR__ . '/summary.php' ?>
    </aside>
</div>
