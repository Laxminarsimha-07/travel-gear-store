<?php

declare(strict_types=1);

// Run this every 5 minutes with cron. It cancels online orders that were not
// paid within 30 minutes and puts their stock back on sale.

require __DIR__ . '/../src/bootstrap.php';

$count = (new App\Orders(App\Database::connect()))->releaseUnpaid(30);

echo "Released $count unpaid order(s).\n";
