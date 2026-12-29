<?php
$available = array_filter($product['variants'], fn (array $variant): bool => $variant['stock'] > 0);
$selected = reset($available) ?: $product['variants'][0];

// Tells search engines the name, price and stock of this product.
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'description' => $product['description'],
    'category' => $product['category'],
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'INR',
        'price' => number_format($product['price_paise'] / 100, 2, '.', ''),
        'availability' => 'https://schema.org/' . ($available ? 'InStock' : 'OutOfStock'),
    ],
];
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<p class="back"><a href="<?= e(url('/')) ?>">All bags</a></p>

<div class="product">
    <div class="photo photo-large"><?= bagDrawing($product['category'], $selected['hex']) ?></div>
    <div>
        <h1><?= e($product['name']) ?></h1>
        <p class="price"><?= rupees($product['price_paise']) ?></p>
        <p><?= e($product['description']) ?></p>

        <form method="post" action="<?= e(url('/cart/add')) ?>">
            <?= csrfField() ?>
            <fieldset>
                <legend>Colour</legend>
                <?php foreach ($product['variants'] as $variant): ?>
                    <label class="colour">
                        <input type="radio" name="variant_id" value="<?= e($variant['id']) ?>" data-hex="<?= e($variant['hex']) ?>"
                            <?= $variant['id'] === $selected['id'] ? 'checked' : '' ?> <?= $variant['stock'] < 1 ? 'disabled' : '' ?>>
                        <span class="swatch" style="background: <?= e($variant['hex']) ?>"></span>
                        <?= e($variant['colour']) ?>
                        <?php if ($variant['stock'] < 1): ?><span class="note">Sold out</span>
                        <?php elseif ($variant['stock'] <= 3): ?><span class="note">Only <?= e($variant['stock']) ?> left</span><?php endif ?>
                    </label>
                <?php endforeach ?>
            </fieldset>
            <label>Quantity
                <input class="small" type="number" name="quantity" value="1" min="1" max="<?= App\Cart::MAX_PER_ITEM ?>">
            </label>
            <button <?= $available ? '' : 'disabled' ?>><?= $available ? 'Add to cart' : 'Sold out' ?></button>
        </form>
        <p class="note">Cash on delivery available. Free delivery from ₹999.</p>
    </div>
</div>
<script src="<?= e(url('/product.js')) ?>" defer></script>
