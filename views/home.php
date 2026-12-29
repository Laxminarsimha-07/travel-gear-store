<h1>Bags for the next trip</h1>

<form class="filters" method="get" action="<?= e(url('/')) ?>">
    <label>Search
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Backpack">
    </label>
    <label>Category
        <select name="category">
            <option value="">All</option>
            <?php foreach ($categories as $category): ?>
                <option <?= $category === $filters['category'] ? 'selected' : '' ?>><?= e($category) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Sort by
        <select name="sort">
            <?php foreach (['newest' => 'Newest', 'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $value === $filters['sort'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button>Show bags</button>
</form>

<?php if ($products === []): ?>
    <p class="empty">No bags match your search. <a href="<?= e(url('/')) ?>">See all bags</a></p>
<?php endif ?>

<ul class="grid">
    <?php foreach ($products as $product): ?>
        <li>
            <a class="card" href="<?= e(url('/product/' . $product['slug'])) ?>">
                <span class="photo"><?= bagDrawing($product['category'], $product['hex']) ?></span>
                <span class="card-name"><?= e($product['name']) ?></span>
                <span class="card-price"><?= rupees($product['price_paise']) ?></span>
                <?php if ((int) $product['stock'] === 0): ?><span class="note">Sold out</span><?php endif ?>
            </a>
        </li>
    <?php endforeach ?>
</ul>
