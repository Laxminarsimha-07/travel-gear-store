# Mini Travel Store

A small online shop for travel bags, built with **PHP 8 and MySQL** without a framework. The main goal is a checkout that stays correct: the stock never goes below zero, and the browser is never trusted with a price or a payment result.

![Home page](docs/home.png)

| Product page | Checkout |
|---|---|
| ![Product page](docs/product.png) | ![Checkout](docs/checkout.png) |

## Features

- Product list with search, category filter and price sort
- Product page with colours, and separate stock for each colour
- Cart stored in the session
- Checkout with cash on delivery
- Razorpay online payment (test mode) with signature check and webhook, shown only when keys are added
- Product data in JSON-LD for search engines
- Works on phones and computers

## How the important parts work

| Problem | Solution | File |
|---|---|---|
| Two people buy the last bag | Stock is checked and reduced in one `UPDATE`, inside a transaction | `src/Orders.php` |
| One step of an order fails | The transaction is rolled back, so nothing is half-saved | `src/Orders.php` |
| The browser sends a wrong price | Prices are read only from the database | `src/Cart.php`, `src/Orders.php` |
| Someone fakes a payment | HMAC-SHA256 signature check on the server | `src/Razorpay.php` |
| The same webhook arrives twice | Event IDs are saved, and only a pending order can become paid | `src/Orders.php` |
| A customer never pays | A cron script cancels the order after 30 minutes and returns the stock | `bin/release-unpaid-orders.php` |
| SQL injection, XSS, CSRF | Prepared statements, escaped output, a token in every form | `src/`, `views/` |
| Guessing another customer's order | Order links use a long random token, not the order number | `src/Orders.php` |

## Folders

```
public/     index.php (all requests start here), CSS and JavaScript
src/        PHP classes: Products, Cart, Orders, Razorpay
views/      HTML pages
database/   tables and sample products
bin/        cron script
tests/      automated tests
```

## Run it with XAMPP

1. Put this folder in `C:\xampp\htdocs\travel-gear-store`.
2. Start **Apache** and **MySQL** in XAMPP.
3. In phpMyAdmin, open **Import** and choose `database/schema.sql`.
4. Open http://localhost/travel-gear-store/

To use other database details or Razorpay **test** keys, copy `.env.example` to `.env` and fill it in. For the webhook, use the URL `/webhook/razorpay` and the event `order.paid`.

## Tests

```bash
composer install
composer test
```

The tests use the database from `database/schema.sql` and change its stock and orders. GitHub Actions runs them against MySQL on every push.

## Not done yet

- Try the full Razorpay flow with real test keys on a public URL
- Customer login and an admin page
- Shipping API for delivery dates and tracking
