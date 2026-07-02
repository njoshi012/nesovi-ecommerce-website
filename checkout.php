<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/shiprocket.php';
$pageTitle = 'Checkout';

$items = cart_products();
if (empty($items)) {
    header('Location: /cart.php');
    exit;
}
$subtotal = cart_subtotal();
$shipping = shipping_fee($subtotal);
$total = $subtotal + $shipping;

$errors = [];
$values = [
    'name' => '', 'email' => '', 'phone' => '',
    'address1' => '', 'address2' => '', 'city' => '', 'state' => '', 'pincode' => '',
    'payment_method' => 'cod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try submitting again.';
    } elseif (!rate_limit('checkout_submit', 8, 300)) {
        $errors[] = 'Too many attempts. Please wait a few minutes and try again.';
    } else {
        foreach ($values as $key => $default) {
            $values[$key] = trim($_POST[$key] ?? $default);
        }

        if (mb_strlen($values['name']) < 2) $errors[] = 'Please enter your full name.';
        if (!valid_email($values['email'])) $errors[] = 'Please enter a valid email address.';
        if (!valid_phone($values['phone'])) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
        if (mb_strlen($values['address1']) < 5) $errors[] = 'Please enter your full address.';
        if (mb_strlen($values['city']) < 2) $errors[] = 'Please enter your city.';
        if (mb_strlen($values['state']) < 2) $errors[] = 'Please enter your state.';
        if (!valid_pincode($values['pincode'])) $errors[] = 'Please enter a valid 6-digit pincode.';
        if (!in_array($values['payment_method'], ['cod', 'prepaid'], true)) $errors[] = 'Please choose a valid payment method.';
        if ($values['payment_method'] === 'prepaid') $errors[] = 'Online prepaid checkout is being finalized — please choose Cash on Delivery for now.';

        // Re-verify products are still in stock and re-derive amounts server-side
        // (never trust totals sent from the client)
        $items = cart_products();
        if (empty($items)) $errors[] = 'Your cart is empty.';
        foreach ($items as $it) {
            if (!$it['in_stock']) $errors[] = e($it['title']) . ' just sold out — please remove it from your cart.';
        }

        if (empty($errors)) {
            $subtotal = cart_subtotal();
            $shipping = shipping_fee($subtotal);
            $total = $subtotal + $shipping;
            $orderNumber = generate_order_number();

            try {
                $pdo = db();
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO orders (order_number, customer_name, customer_email, customer_phone,
                        address_line1, address_line2, city, state, pincode, payment_method,
                        subtotal, shipping_fee, total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $orderNumber, $values['name'], $values['email'], $values['phone'],
                    $values['address1'], $values['address2'], $values['city'], $values['state'], $values['pincode'],
                    $values['payment_method'], $subtotal, $shipping, $total,
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    "INSERT INTO order_items (order_id, product_id, title, price, quantity) VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($items as $it) {
                    $itemStmt->execute([$orderId, $it['id'], $it['title'], $it['price'], $it['qty']]);
                    // Decrement inventory, never below zero
                    $pdo->prepare("UPDATE products SET inventory = GREATEST(0, inventory - ?), in_stock = IF(inventory - ? <= 0, 0, 1) WHERE id = ?")
                        ->execute([$it['qty'], $it['qty'], $it['id']]);
                }

                $pdo->commit();

                // Attempt Shiprocket handoff (safely no-ops if not configured yet)
                $orderRow = $pdo->query("SELECT * FROM orders WHERE id = $orderId")->fetch();
                $itemRows = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $itemRows->execute([$orderId]);
                $result = shiprocket_create_order($orderRow, $itemRows->fetchAll());
                if (!empty($result['success'])) {
                    $pdo->prepare("UPDATE orders SET shiprocket_order_id = ?, shiprocket_status = 'synced' WHERE id = ?")
                        ->execute([$result['shiprocket_order_id'], $orderId]);
                } else {
                    $reason = $result['reason'] ?? 'unknown';
                    $status = $reason === 'not_configured' ? 'pending' : 'failed';
                    $pdo->prepare("UPDATE orders SET shiprocket_status = ?, shiprocket_error = ? WHERE id = ?")
                        ->execute([$status, substr('auto-push: ' . $reason, 0, 255), $orderId]);
                }

                unset($_SESSION['cart']);
                header('Location: /order-success.php?order=' . urlencode($orderNumber));
                exit;

            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Order creation failed: ' . $e->getMessage());
                $errors[] = 'Something went wrong placing your order. Please try again.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="checkout-grid">
  <div>
    <div class="section-head" style="text-align:left;">
      <p class="eyebrow">Step 2 of 2</p>
      <h1>Checkout</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/checkout.php" novalidate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" value="<?= e($values['name']) ?>" required autocomplete="name">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($values['email']) ?>" required autocomplete="email">
        </div>
        <div class="form-group">
          <label for="phone">Mobile Number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($values['phone']) ?>" required autocomplete="tel" maxlength="10">
        </div>
      </div>
      <div class="form-group">
        <label for="address1">Address</label>
        <input type="text" id="address1" name="address1" value="<?= e($values['address1']) ?>" required autocomplete="address-line1" placeholder="House no, street, area">
      </div>
      <div class="form-group">
        <label for="address2">Apartment, suite, etc. (optional)</label>
        <input type="text" id="address2" name="address2" value="<?= e($values['address2']) ?>" autocomplete="address-line2">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="city">City</label>
          <input type="text" id="city" name="city" value="<?= e($values['city']) ?>" required autocomplete="address-level2">
        </div>
        <div class="form-group">
          <label for="state">State</label>
          <input type="text" id="state" name="state" value="<?= e($values['state']) ?>" required autocomplete="address-level1">
        </div>
      </div>
      <div class="form-group">
        <label for="pincode">Pincode</label>
        <input type="text" id="pincode" name="pincode" value="<?= e($values['pincode']) ?>" required maxlength="6" autocomplete="postal-code">
      </div>

      <div class="form-group">
        <label>Payment Method</label>
        <div class="payment-options">
          <label class="payment-option">
            <input type="radio" name="payment_method" value="cod" checked>
            Cash on Delivery
          </label>
          <label class="payment-option disabled">
            <input type="radio" name="payment_method" value="prepaid" disabled>
            Pay Online (coming soon — via Shiprocket Checkout)
          </label>
        </div>
      </div>

      <button type="submit" class="btn btn-solid btn-block">Place Order</button>
    </form>
  </div>

  <div class="order-summary-box">
    <h3 style="margin-bottom:16px;">Order Summary</h3>
    <?php foreach ($items as $it): ?>
      <div class="line-item">
        <span><?= e($it['title']) ?> × <?= (int)$it['qty'] ?></span>
        <span><?= money($it['line_total']) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="chain-divider left" style="margin:16px 0;"><span></span><span></span><span></span></div>
    <div class="line-item"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
    <div class="line-item"><span>Shipping</span><span><?= $shipping > 0 ? money($shipping) : 'Free' ?></span></div>
    <div class="line-item" style="font-size:16px; font-weight:500; margin-top:10px;"><span>Total</span><span><?= money($total) ?></span></div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
