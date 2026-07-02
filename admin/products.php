<?php
require_once __DIR__ . '/_layout.php';
admin_guard();
$pdo = db();

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { http_response_code(403); die('Security check failed.'); }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'quick_update' && $id) {
        $price   = max(0, (float)($_POST['price'] ?? 0));
        $compare = $_POST['compare_at_price'] === '' ? null : max(0, (float)$_POST['compare_at_price']);
        $inv     = max(0, (int)($_POST['inventory'] ?? 0));
        $active  = isset($_POST['is_active']) ? 1 : 0;
        $inStock = $inv > 0 ? 1 : 0;
        $pdo->prepare("UPDATE products SET price=?, compare_at_price=?, inventory=?, in_stock=?, is_active=? WHERE id=?")
            ->execute([$price, $compare, $inv, $inStock, $active, $id]);
        admin_flash('Product #' . $id . ' updated.');
        header('Location: ' . ($_POST['return'] ?: '/admin/products.php')); exit;
    }

    if ($action === 'save_product' && $id) {
        $title   = trim($_POST['title'] ?? '');
        $slug    = trim($_POST['slug'] ?? '');
        $sku     = trim($_POST['sku'] ?? '');
        $cat     = trim($_POST['category'] ?? '');
        $price   = max(0, (float)($_POST['price'] ?? 0));
        $compare = $_POST['compare_at_price'] === '' ? null : max(0, (float)$_POST['compare_at_price']);
        $inv     = max(0, (int)($_POST['inventory'] ?? 0));
        $active  = isset($_POST['is_active']) ? 1 : 0;
        $img     = trim($_POST['image_url'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $inStock = $inv > 0 ? 1 : 0;
        try {
            $pdo->prepare("UPDATE products SET title=?, slug=?, sku=?, category=?, price=?, compare_at_price=?,
                           inventory=?, in_stock=?, is_active=?, image_url=?, description=? WHERE id=?")
                ->execute([$title,$slug,$sku,$cat,$price,$compare,$inv,$inStock,$active,$img,$desc,$id]);
            admin_flash('Saved “' . $title . '”.');
        } catch (Exception $e) {
            admin_flash('Save failed (duplicate slug/SKU?): ' . $e->getMessage());
        }
        header('Location: /admin/products.php'); exit;
    }

    if ($action === 'delete' && $id) {
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
        admin_flash('Product deleted.');
        header('Location: /admin/products.php'); exit;
    }
}

/* ---------------- Edit view ---------------- */
$editId = (int)($_GET['edit'] ?? 0);
if ($editId) {
    $p = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $p->execute([$editId]);
    $prod = $p->fetch();
    if (!$prod) { admin_flash('Product not found.'); header('Location: /admin/products.php'); exit; }
    admin_head('Edit Product', 'products');
    ?>
    <h1>Edit Product</h1>
    <p class="sub"><a href="/admin/products.php">← Back to all products</a></p>
    <div class="card" style="padding:22px;max-width:720px">
      <form method="POST" action="/admin/products.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_product">
        <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
        <div class="field"><label>Title</label><input type="text" name="title" value="<?= e($prod['title']) ?>" required></div>
        <div style="display:flex;gap:14px">
          <div class="field" style="flex:1"><label>Slug (URL)</label><input type="text" name="slug" value="<?= e($prod['slug']) ?>" required></div>
          <div class="field" style="flex:1"><label>SKU</label><input type="text" name="sku" value="<?= e($prod['sku']) ?>" required></div>
        </div>
        <div style="display:flex;gap:14px">
          <div class="field" style="flex:1"><label>Category / Collection</label><input type="text" name="category" value="<?= e($prod['category']) ?>"></div>
          <div class="field" style="flex:1"><label>Inventory</label><input type="number" name="inventory" value="<?= (int)$prod['inventory'] ?>" min="0"></div>
        </div>
        <div style="display:flex;gap:14px">
          <div class="field" style="flex:1"><label>Price (₹)</label><input type="number" step="0.01" name="price" value="<?= e(rtrim(rtrim(number_format((float)$prod['price'],2,'.',''),'0'),'.')) ?>" required></div>
          <div class="field" style="flex:1"><label>Compare-at price (₹, optional)</label><input type="number" step="0.01" name="compare_at_price" value="<?= $prod['compare_at_price'] !== null ? e(rtrim(rtrim(number_format((float)$prod['compare_at_price'],2,'.',''),'0'),'.')) : '' ?>"></div>
        </div>
        <div class="field"><label>Image URL</label><input type="url" name="image_url" value="<?= e($prod['image_url']) ?>"></div>
        <?php if ($prod['image_url']): ?><img class="thumb" style="width:90px;height:90px" src="<?= e($prod['image_url']) ?>" alt=""><?php endif; ?>
        <div class="field" style="margin-top:14px"><label>Description</label><textarea name="description" rows="4"><?= e($prod['description']) ?></textarea></div>
        <div class="field"><label><input type="checkbox" name="is_active" value="1" <?= $prod['is_active'] ? 'checked' : '' ?>> Active (visible in store)</label></div>
        <button type="submit" class="btn copper">Save changes</button>
        <a href="/admin/products.php" class="btn ghost">Cancel</a>
      </form>
    </div>
    <?php
    admin_foot();
    exit;
}

/* ---------------- List view ---------------- */
$q   = trim($_GET['q'] ?? '');
$cat = trim($_GET['category'] ?? '');
$categories = array_column($pdo->query("SELECT DISTINCT category FROM products WHERE category!='' ORDER BY category")->fetchAll(), 'category');

$where = []; $args = [];
if ($q !== '')   { $where[] = "(title LIKE ? OR sku LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat !== '') { $where[] = "category = ?"; $args[] = $cat; }
$sql = "SELECT * FROM products" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY id DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($args);
$products = $stmt->fetchAll();
$returnUrl = '/admin/products.php?' . http_build_query(array_filter(['q'=>$q,'category'=>$cat]));

admin_head('Products', 'products');
$flash = admin_flash();
?>
<h1>Products</h1>
<p class="sub">Edit prices and stock inline, or open a product for full editing. <?= count($products) ?> shown.</p>
<?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>

<div class="toolbar">
  <form method="GET" action="/admin/products.php" style="display:flex;gap:8px;flex-wrap:wrap">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search title or SKU" style="width:220px">
    <select name="category" onchange="this.form.submit()">
      <option value="">All collections</option>
      <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>" <?= $cat===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <button class="btn sm" type="submit">Filter</button>
    <?php if ($q||$cat): ?><a class="btn ghost sm" href="/admin/products.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <table>
    <thead><tr><th></th><th>Product</th><th>Collection</th><th>Price ₹</th><th>Compare ₹</th><th>Inv</th><th>Active</th><th></th><th></th></tr></thead>
    <tbody>
    <?php if (empty($products)): ?>
      <tr><td colspan="9" class="muted" style="text-align:center;padding:22px">No products. Use <a href="/admin/import.php">Import CSV</a> to load your Shopify catalog.</td></tr>
    <?php else: foreach ($products as $p): $fid = 'pf' . (int)$p['id']; ?>
      <tr>
        <td><img class="thumb" src="<?= e($p['image_url']) ?>" alt="" loading="lazy"></td>
        <td>
          <div><strong><?= e($p['title']) ?></strong></div>
          <small class="hint"><?= e($p['sku']) ?> · <a href="/product.php?slug=<?= e($p['slug']) ?>" target="_blank">view ↗</a></small>
        </td>
        <td class="muted"><?= e($p['category']) ?></td>
        <td><input form="<?= $fid ?>" class="inline-input" type="number" step="0.01" name="price" value="<?= e(rtrim(rtrim(number_format((float)$p['price'],2,'.',''),'0'),'.')) ?>"></td>
        <td><input form="<?= $fid ?>" class="inline-input" type="number" step="0.01" name="compare_at_price" value="<?= $p['compare_at_price']!==null ? e(rtrim(rtrim(number_format((float)$p['compare_at_price'],2,'.',''),'0'),'.')) : '' ?>" placeholder="—"></td>
        <td><input form="<?= $fid ?>" class="inline-input" style="width:64px" type="number" name="inventory" value="<?= (int)$p['inventory'] ?>"></td>
        <td style="text-align:center"><input form="<?= $fid ?>" type="checkbox" name="is_active" value="1" <?= $p['is_active']?'checked':'' ?>></td>
        <td><button form="<?= $fid ?>" class="btn sm copper" type="submit">Save</button></td>
        <td><a class="btn sm ghost" href="/admin/products.php?edit=<?= (int)$p['id'] ?>">Edit</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php foreach ($products as $p): $fid = 'pf' . (int)$p['id']; ?>
  <form id="<?= $fid ?>" method="POST" action="/admin/products.php" style="display:none">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="quick_update">
    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
  </form>
<?php endforeach; ?>
<?php admin_foot(); ?>
