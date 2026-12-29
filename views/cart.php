<h1>Your cart</h1>

<?php if ($lines === []): ?>
    <p class="empty">Your cart is empty. <a href="<?= e(url('/')) ?>">Find a bag</a></p>
    <?php return ?>
<?php endif ?>

<ul class="lines">
    <?php foreach ($lines as $line): ?>
        <li>
            <span class="photo photo-small"><?= bagDrawing($line['category'], $line['hex']) ?></span>
            <div class="line-text">
                <a href="<?= e(url('/product/' . $line['slug'])) ?>"><?= e($line['name']) ?></a>
                <span class="note"><?= e($line['colour']) ?></span>
                <?php if ($line['stock'] < $line['quantity']): ?>
                    <span class="error">Only <?= e($line['stock']) ?> in stock. Reduce the quantity.</span>
                <?php endif ?>
            </div>
            <form method="post" action="<?= e(url('/cart/update')) ?>" class="inline">
                <?= csrfField() ?>
                <input type="hidden" name="variant_id" value="<?= e($line['id']) ?>">
                <input class="small" type="number" name="quantity" value="<?= e($line['quantity']) ?>" min="0" max="<?= App\Cart::MAX_PER_ITEM ?>" aria-label="Quantity of <?= e($line['name']) ?>">
                <button class="quiet">Update</button>
                <button class="quiet" name="quantity" value="0">Remove</button>
            </form>
            <strong><?= rupees($line['line_paise']) ?></strong>
        </li>
    <?php endforeach ?>
</ul>

<div class="cart-end">
    <?php require __DIR__ . '/summary.php' ?>
    <a class="button" href="<?= e(url('/checkout')) ?>">Checkout</a>
</div>
