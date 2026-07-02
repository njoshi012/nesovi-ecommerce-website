<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------------- CSRF protection ---------------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_verify(): bool {
    $sent = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

/* ---------------- Output helpers ---------------- */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money($amount): string {
    return SITE_CURRENCY_SYMBOL . number_format((float)$amount, 0);
}

/* ---------------- Site settings (key/value store) ---------------- */
function settings_all(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query("SELECT setting_key, setting_value FROM settings") as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            $cache = [];
        }
    }
    return $cache;
}

function setting(string $key, ?string $default = null): ?string {
    $all = settings_all();
    return array_key_exists($key, $all) && $all[$key] !== '' ? $all[$key] : $default;
}

function setting_save(string $key, string $value): void {
    $stmt = db()->prepare(
        "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->execute([$key, $value]);
}

/* ---------------- Simple rate limiting (naive, session based) ---------------- */
function rate_limit(string $key, int $maxAttempts, int $windowSeconds): bool {
    $now = time();
    $bucket = $_SESSION['rate_' . $key] ?? ['count' => 0, 'start' => $now];
    if ($now - $bucket['start'] > $windowSeconds) {
        $bucket = ['count' => 0, 'start' => $now];
    }
    $bucket['count']++;
    $_SESSION['rate_' . $key] = $bucket;
    return $bucket['count'] <= $maxAttempts;
}

/* ---------------- Cart (session-based) ---------------- */
function cart(): array {
    return $_SESSION['cart'] ?? [];
}

function cart_add(int $productId, int $qty = 1): void {
    $qty = max(1, min(10, $qty)); // sanity cap
    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = 0;
    }
    $_SESSION['cart'][$productId] += $qty;
}

function cart_set(int $productId, int $qty): void {
    $qty = max(0, min(10, $qty));
    if ($qty === 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = $qty;
    }
}

function cart_remove(int $productId): void {
    unset($_SESSION['cart'][$productId]);
}

function cart_count(): int {
    return array_sum(cart());
}

function cart_products(): array {
    $cart = cart();
    if (empty($cart)) return [];
    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND is_active = 1");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    foreach ($products as &$p) {
        $p['qty'] = $cart[$p['id']] ?? 1;
        $p['line_total'] = $p['qty'] * $p['price'];
    }
    return $products;
}

function cart_subtotal(): float {
    $total = 0;
    foreach (cart_products() as $p) {
        $total += $p['line_total'];
    }
    return $total;
}

function shipping_fee(float $subtotal): float {
    if ($subtotal <= 0) return 0;
    return $subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : FLAT_SHIPPING_FEE;
}

function generate_order_number(): string {
    return 'NSV' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/* ---------------- Validation ---------------- */
function valid_phone(string $phone): bool {
    return (bool) preg_match('/^[6-9]\d{9}$/', preg_replace('/\D/', '', $phone) ?: '');
}

function valid_pincode(string $pin): bool {
    return (bool) preg_match('/^\d{6}$/', $pin);
}

function valid_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}
