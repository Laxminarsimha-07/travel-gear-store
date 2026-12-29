<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Mini Travel Store</title>
    <meta name="description" content="<?= e($description ?? 'Backpacks, duffels, slings and organisers for everyday travel.') ?>">
    <link rel="stylesheet" href="<?= e(url('/style.css')) ?>">
    <link rel="icon" href="data:,">
</head>
<body>
<header class="site-header">
    <a class="logo" href="<?= e(url('/')) ?>">Mini Travel Store</a>
    <a class="cart-link" href="<?= e(url('/cart')) ?>">Cart (<?= array_sum($_SESSION['cart'] ?? []) ?>)</a>
</header>
<main>
<?= $content ?>
</main>
<footer class="site-footer">
    <p>A learning project built with PHP and MySQL. Nothing here is really for sale.</p>
</footer>
</body>
</html>
