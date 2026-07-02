<?php
require_once __DIR__ . '/_layout.php';
admin_guard();
$pdo = db();

/**
 * Collections are the storefront "category" groupings (this is how the shop
 * filters already work: /shop.php?category=…). Renaming here updates every
 * product in that group so the storefront nav stays consistent.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { http_response_code(403); die('Security check failed.'); }
    $action = $_POST['action'] ?? '';
    $from   = trim($_POST['from'] ?? '');

    if ($action === 'rename' && $from !== '') {
        $to = trim($_POST['to'] ?? '');
        if ($to !== '') {
            $stmt = $pdo->prepare("UPDATE products SET category=? WHERE category=?");
            $stmt->execute([$to, $from]);
            admin_flash('Renamed “' . $from . '” → “' . $to . '” (' . $stmt->rowCount() . ' products).');
        }
        header('Location: /admin/collections.php'); exit;
    }

    if ($action === 'toggle' && $from !== '') {
        $active = (int)($_POST['activate'] ?? 0) === 1 ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE products SET is_active=? WHERE category=?");
        $stmt->execute([$active, $from]);
        admin_flash(($active ? 'Activated' : 'Hidden') . ' all products in “' . $from . '” (' . $stmt->rowCount() . ').');
        header('Location: /admin/collections.php'); exit;
    }
}

$rows = $pdo->query(
    "SELECT category,
            COUNT(*) AS total,
            SUM(is_active=1) AS active_count,
            SUM(in_stock=1) AS in_stock_count,
            MIN(price) AS min_price, MAX(price) AS max_price
     FROM products WHERE category != ''
     GROUP BY category ORDER BY category"
)->fetchAll();
$uncategorized = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE category=''")->fetchColumn();

admin_head('Collections', 'collections');
$flash = admin_flash();
?>
<h1>Collections</h1>
<p class="sub">Collections are your product categories — the same groupings shown in the storefront menu and on <code>/shop.php</code>. <?= count($rows) ?> collection(s).</p>
<?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>

<div class="card">
  <table>
    <thead><tr><th>Collection</th><th>Products</th><th>Active</th><th>In stock</th><th>Price range</th><th>Rename</th><th>Visibility</th></tr></thead>
    <tbody>
    <?php if (empty($rows)): ?>
      <tr><td colspan="7" class="muted" style="text-align:center;padding:22px">No collections yet — import products or set a category on a product.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['category']) ?></strong><br><small class="hint"><a href="/shop.php?category=<?= urlencode($r['category']) ?>" target="_blank">view in store ↗</a> · <a href="/admin/products.php?category=<?= urlencode($r['category']) ?>">edit products</a></small></td>
        <td><?= (int)$r['total'] ?></td>
        <td><?= (int)$r['active_count'] ?></td>
        <td><?= (int)$r['in_stock_count'] ?></td>
        <td class="muted"><?= money($r['min_price']) ?> – <?= money($r['max_price']) ?></td>
        <td>
          <form method="POST" action="/admin/collections.php" style="display:flex;gap:6px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="rename">
            <input type="hidden" name="from" value="<?= e($r['category']) ?>">
            <input type="text" name="to" value="<?= e($r['category']) ?>" style="width:130px">
            <button class="btn sm" type="submit">Save</button>
          </form>
        </td>
        <td>
          <form method="POST" action="/admin/collections.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="from" value="<?= e($r['category']) ?>">
            <input type="hidden" name="activate" value="<?= (int)$r['active_count'] > 0 ? 0 : 1 ?>">
            <button class="btn sm ghost" type="submit"><?= (int)$r['active_count'] > 0 ? 'Hide all' : 'Show all' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    <?php if ($uncategorized > 0): ?>
      <tr><td class="muted"><em>Uncategorized</em></td><td><?= $uncategorized ?></td><td colspan="5" class="hint">These products have no collection — set one via <a href="/admin/products.php">Products</a>.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
