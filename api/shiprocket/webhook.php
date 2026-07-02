<?php
/**
 * SHIPROCKET WEBHOOK — currently inactive placeholder.
 *
 * Once you set up Shiprocket, you can register this URL in
 * Shiprocket > Settings > API > Webhooks to receive shipment status
 * updates (shipped, out for delivery, delivered, etc.) and keep this
 * database's `orders.order_status` in sync automatically.
 *
 * IMPORTANT before going live with this:
 *  1. Set a webhook secret in Shiprocket and verify it below
 *     (compare against a constant you add to config.php).
 *  2. Validate the payload shape against Shiprocket's current docs —
 *     their webhook schema can change, so re-check apidocs.shiprocket.in.
 */

require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

// TODO: once you have a webhook secret from Shiprocket, verify it here, e.g.:
// $incomingSecret = $_SERVER['HTTP_X_SHIPROCKET_SECRET'] ?? '';
// if (!hash_equals(SHIPROCKET_WEBHOOK_SECRET, $incomingSecret)) {
//     http_response_code(401);
//     echo json_encode(['success' => false]);
//     exit;
// }

http_response_code(501);
echo json_encode([
    'success' => false,
    'message' => 'Shiprocket webhook not yet configured. See comments in this file.',
]);
