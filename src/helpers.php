<?php

declare(strict_types=1);

/** Reads one setting: first from the server, then from .env, then the default. */
function config(string $key, string $default = ''): string
{
    static $file = null;

    if ($file === null) {
        $path = __DIR__ . '/../.env';
        $file = is_file($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : [];
    }

    $server = getenv($key);

    return $server !== false ? $server : ($file[$key] ?? $default);
}

/** Makes text safe to print in HTML. This stops XSS. */
function e(string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/** 189900 paise becomes ₹1,899 (Indian comma style: ₹1,23,456). */
function rupees(int $paise): string
{
    $whole = (string) intdiv($paise, 100);
    $lastThree = substr($whole, -3);
    $rest = substr($whole, 0, -3);

    if ($rest !== '') {
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',';
    }

    $decimals = $paise % 100 === 0 ? '' : sprintf('.%02d', $paise % 100);

    return '₹' . $rest . $lastThree . $decimals;
}

/** The folder the site runs in, for example /travel-gear-store. */
function basePath(): string
{
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    return str_ends_with($folder, '/public') ? substr($folder, 0, -7) : $folder;
}

function url(string $path): string
{
    return basePath() . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** A secret value in every form. Other websites cannot know it. This stops CSRF. */
function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/** Shows a page from the views folder inside the common layout. */
function view(string $name, array $data = [], int $status = 200): void
{
    http_response_code($status);
    extract($data);
    ob_start();
    require __DIR__ . "/../views/$name.php";
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

/** Prints a simple drawing for a product category in the given colour. */
function bagDrawing(string $category, string $hex): string
{
    $shapes = [
        'Backpacks' => '<path class="line" d="M80 48c0-26 40-26 40 0"/><rect x="52" y="44" width="96" height="118" rx="24"/><rect class="shade" x="66" y="102" width="68" height="44" rx="9"/><path class="line" d="M66 78h68M88 116h24"/>',
        'Duffels' => '<path class="line" d="M68 82c0-46 64-46 64 0"/><rect x="26" y="76" width="148" height="76" rx="30"/><path class="shade" d="M62 76h12v76H62zM126 76h12v76h-12z"/><path class="line" d="M80 94h40"/>',
        'Slings' => '<path class="line" d="M56 104C48 30 150 24 146 100"/><rect x="42" y="92" width="116" height="62" rx="22"/><rect class="shade" x="58" y="116" width="84" height="26" rx="8"/><path class="line" d="M62 106h76"/>',
        'Organisers' => '<rect x="42" y="54" width="116" height="100" rx="14"/><rect class="shade" x="54" y="86" width="40" height="56" rx="6"/><rect class="shade" x="106" y="86" width="40" height="24" rx="6"/><rect class="shade" x="106" y="118" width="40" height="24" rx="6"/><path class="line" d="M54 72h92"/>',
    ];

    return '<svg class="bag" viewBox="0 0 200 190" aria-hidden="true" fill="' . e($hex) . '">'
        . ($shapes[$category] ?? $shapes['Backpacks']) . '</svg>';
}
