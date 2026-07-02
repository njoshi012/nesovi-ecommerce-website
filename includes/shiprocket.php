<?php
/**
 * SHIPROCKET INTEGRATION
 * -----------------------
 * This file is fully wired up but stays INACTIVE until you fill in
 * SHIPROCKET_EMAIL and SHIPROCKET_PASSWORD in config/config.php.
 *
 * Until then, orders are simply saved with shiprocket_order_id = NULL and
 * order_status = 'new' — you can push them to Shiprocket manually from
 * your Shiprocket dashboard, or come back here once you have API access.
 *
 * Docs: https://apidocs.shiprocket.in/
 * Auth:   POST https://apiv2.shiprocket.in/v1/external/auth/login
 * Order:  POST https://apiv2.shiprocket.in/v1/external/orders/create/adhoc
 */

require_once __DIR__ . '/../config/config.php';

function shiprocket_is_configured(): bool {
    return SHIPROCKET_EMAIL !== '' && SHIPROCKET_PASSWORD !== '';
}

/**
 * Gets (and caches for the request) a Shiprocket auth token.
 * Returns null if not configured or the request fails.
 */
function shiprocket_get_token(): ?string {
    if (!shiprocket_is_configured()) return null;

    static $token = null;
    if ($token !== null) return $token;

    $ch = curl_init('https://apiv2.shiprocket.in/v1/external/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'email' => SHIPROCKET_EMAIL,
            'password' => SHIPROCKET_PASSWORD,
        ]),
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        error_log('Shiprocket auth failed: HTTP ' . $httpCode);
        return null;
    }
    $data = json_decode($response, true);
    $token = $data['token'] ?? null;
    return $token;
}

/**
 * Pushes a confirmed local order to Shiprocket as an adhoc order.
 * Safe to call even when Shiprocket isn't configured yet — it will
 * simply return ['success' => false, 'reason' => 'not_configured'].
 *
 * @param array $order       Row from the `orders` table
 * @param array $orderItems  Rows from `order_items` for this order
 */
function shiprocket_create_order(array $order, array $orderItems): array {
    if (!shiprocket_is_configured()) {
        return ['success' => false, 'reason' => 'not_configured'];
    }

    $token = shiprocket_get_token();
    if (!$token) {
        return ['success' => false, 'reason' => 'auth_failed'];
    }

    $items = array_map(function ($item) {
        return [
            'name' => $item['title'],
            'sku' => 'NSV-' . $item['product_id'],
            'units' => (int)$item['quantity'],
            'selling_price' => (string)$item['price'],
        ];
    }, $orderItems);

    $payload = [
        'order_id' => $order['order_number'],
        'order_date' => date('Y-m-d H:i', strtotime($order['created_at'])),
        'pickup_location' => SHIPROCKET_PICKUP_LOCATION,
        'billing_customer_name' => $order['customer_name'],
        'billing_address' => $order['address_line1'] . ' ' . $order['address_line2'],
        'billing_city' => $order['city'],
        'billing_pincode' => $order['pincode'],
        'billing_state' => $order['state'],
        'billing_country' => 'India',
        'billing_email' => $order['customer_email'],
        'billing_phone' => $order['customer_phone'],
        'shipping_is_billing' => true,
        'order_items' => $items,
        'payment_method' => $order['payment_method'] === 'cod' ? 'COD' : 'Prepaid',
        'sub_total' => (string)$order['subtotal'],
        'length' => 10, 'breadth' => 10, 'height' => 5, 'weight' => 0.3,
    ];

    $ch = curl_init('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        return [
            'success' => true,
            'shiprocket_order_id' => $data['order_id'] ?? null,
            'shipment_id' => $data['shipment_id'] ?? null,
        ];
    }

    error_log('Shiprocket order creation failed: HTTP ' . $httpCode . ' ' . $response);
    return ['success' => false, 'reason' => 'api_error', 'http_code' => $httpCode];
}
