<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

require_once __DIR__ . '/../db.php';

function app_is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function app_is_admin(): bool
{
    return app_is_logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

function app_cart_count(): int
{
    $count = 0;
    $cart = $_SESSION['cart'] ?? [];
    foreach ($cart as $qty) {
        $count += (int) $qty;
    }
    return $count;
}

function app_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function app_verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function app_require_post_csrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!app_verify_csrf(is_string($token) ? $token : null)) {
        http_response_code(403);
        exit('Invalid request token. Please refresh and try again.');
    }
}

function app_flash(string $key, ?string $value = null): string
{
    if ($value !== null) {
        $_SESSION[$key] = $value;
        return $value;
    }

    $message = (string) ($_SESSION[$key] ?? '');
    unset($_SESSION[$key]);
    return $message;
}

function app_money(float $amount): string
{
    return number_format(round($amount, 2), 2, '.', ',');
}

function app_column_exists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM {$table} LIKE :column");
        $stmt->execute([':column' => $column]);
        $cache[$key] = (bool) $stmt->fetch();
    } catch (Throwable $exception) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function app_estimated_date(int $offsetDays): string
{
    $date = new DateTime('now');
    $date->modify('+' . max(0, $offsetDays) . ' day');
    return $date->format('D, d M Y');
}

function app_normalize_product_category(array $product): string
{
    $raw = trim((string) ($product['category'] ?? ''));
    if ($raw !== '') {
        return $raw;
    }

    $name = strtolower((string) ($product['name'] ?? ''));
    if (str_contains($name, 'cake')) {
        return 'Cakes';
    }
    if (str_contains($name, 'coffee') || str_contains($name, 'tea')) {
        return 'Drinks';
    }
    if (str_contains($name, 'bun') || str_contains($name, 'bread')) {
        return 'Bread';
    }
    return 'Pastries';
}
