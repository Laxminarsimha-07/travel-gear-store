<?php

declare(strict_types=1);

use App\Cart;
use App\Database;
use App\Orders;
use App\OutOfStock;
use App\PaymentUnavailable;
use App\Products;
use App\Razorpay;

require __DIR__ . '/../src/bootstrap.php';

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);

/** Reads one text value from the form. Arrays and missing values become ''. */
function input(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function customerErrors(array $customer): array
{
    $errors = [];
    if (mb_strlen($customer['name']) < 2 || mb_strlen($customer['name']) > 100) {
        $errors['name'] = 'Enter your full name.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $customer['phone'])) {
        $errors['phone'] = 'Enter a 10-digit mobile number.';
    }
    if (mb_strlen($customer['address']) < 10 || mb_strlen($customer['address']) > 300) {
        $errors['address'] = 'Enter the house number, street and city.';
    }
    if (!preg_match('/^[1-9]\d{5}$/', $customer['pincode'])) {
        $errors['pincode'] = 'Enter a 6-digit pincode.';
    }

    return $errors;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = '/' . trim(substr($path, strlen(basePath())), '/');

try {
    $db = Database::connect();
    $products = new Products($db);
    $orders = new Orders($db);
    $razorpay = Razorpay::fromConfig();

    // Razorpay's server calls this. It has no session, so it proves itself
    // with a signature instead of a CSRF token.
    if ("$method $path" === 'POST /webhook/razorpay') {
        $body = (string) file_get_contents('php://input');
        $eventId = $_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? '';

        if ($eventId === '' || !$razorpay->isValidWebhook($body, $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '')) {
            http_response_code(400);
            exit;
        }

        $event = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $db->beginTransaction();
        if ($orders->isNewEvent($eventId) && ($event['event'] ?? '') === 'order.paid') {
            $orders->markPaid($event['payload']['order']['entity']['id']);
        }
        $db->commit();
        exit;
    }

    session_start();
    $_SESSION['cart'] ??= [];
    $cart = new Cart($_SESSION['cart']);

    if ($method === 'POST' && !hash_equals(csrfToken(), input('csrf'))) {
        view('error', ['title' => 'Please try again', 'message' => 'This form expired. Go back, refresh the page and send it again.'], 403);
        exit;
    }

    switch ("$method $path") {
        case 'GET /':
            $filters = [
                'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
                'category' => is_string($_GET['category'] ?? null) ? $_GET['category'] : '',
                'sort' => is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'newest',
            ];
            view('home', [
                'title' => 'Travel bags and organisers',
                'products' => $products->search($filters['q'], $filters['category'], $filters['sort']),
                'categories' => $products->categories(),
                'filters' => $filters,
            ]);
            break;

        case 'GET /cart':
            view('cart', ['title' => 'Your cart', 'lines' => $cart->lines($products)]);
            break;

        case 'POST /cart/add':
            $variantId = (int) input('variant_id');
            if ($products->variants([$variantId]) !== []) {
                $cart->add($variantId, (int) input('quantity'));
            }
            redirect('/cart');

        case 'POST /cart/update':
            $cart->set((int) input('variant_id'), (int) input('quantity'));
            redirect('/cart');

        case 'GET /checkout':
        case 'POST /checkout':
            $lines = $cart->lines($products);
            if ($lines === []) {
                redirect('/cart');
            }

            $customer = array_combine(
                ['name', 'phone', 'address', 'pincode'],
                array_map(input(...), ['name', 'phone', 'address', 'pincode'])
            );
            $payment = input('payment') === 'online' && $razorpay->isEnabled() ? 'online' : 'cod';
            $errors = $method === 'POST' ? customerErrors($customer) : [];

            if ($method === 'POST' && $errors === []) {
                try {
                    $order = $orders->place($customer, $cart->items(), $payment);
                    if ($payment === 'online') {
                        try {
                            $orders->setRazorpayId($order['id'], $razorpay->createOrder($order['total_paise'], 'order-' . $order['id']));
                        } catch (PaymentUnavailable $error) {
                            $orders->cancel($order['id']);
                            throw $error;
                        }
                    }
                    $cart->clear();
                    redirect('/order/' . $order['token']);
                } catch (OutOfStock $error) {
                    $errors['form'] = $error->getMessage();
                } catch (PaymentUnavailable $error) {
                    error_log((string) $error);
                    $errors['form'] = 'Online payment is not working right now. Try again or choose cash on delivery.';
                }
            }

            view('checkout', [
                'title' => 'Checkout',
                'lines' => $lines,
                'customer' => $customer,
                'errors' => $errors,
                'payment' => $payment,
                'onlineEnabled' => $razorpay->isEnabled(),
            ], $errors === [] ? 200 : 422);
            break;

        case 'POST /payment/verify':
            $order = $orders->findByToken(input('token'));
            // Use OUR saved Razorpay order id, not the one sent by the browser.
            if ($order && $order['razorpay_order_id'] !== null && $razorpay->isValidPayment(
                $order['razorpay_order_id'],
                input('razorpay_payment_id'),
                input('razorpay_signature')
            )) {
                $orders->markPaid($order['razorpay_order_id']);
                redirect('/order/' . $order['token']);
            }
            view('error', ['title' => 'Payment not confirmed', 'message' => 'We could not confirm this payment. If money left your account, it will show on your order page soon.'], 400);
            break;

        default:
            if ($method === 'GET' && preg_match('#^/product/([a-z0-9-]+)$#', $path, $match)
                && $product = $products->findBySlug($match[1])) {
                view('product', ['title' => $product['name'], 'product' => $product, 'description' => $product['description']]);
                break;
            }
            if ($method === 'GET' && preg_match('#^/order/([a-f0-9]{32})$#', $path, $match)
                && $order = $orders->findByToken($match[1])) {
                header('Cache-Control: no-store');
                view('order', ['title' => 'Order #' . $order['id'], 'order' => $order, 'razorpay' => $razorpay]);
                break;
            }
            view('error', ['title' => 'Page not found', 'message' => 'This page does not exist. The bag may have been removed.'], 404);
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log((string) $error);
    view('error', ['title' => 'Something went wrong', 'message' => 'The problem is on our side. Please try again in a minute.'], 500);
}
