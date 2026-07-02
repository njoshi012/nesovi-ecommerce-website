<?php
require_once __DIR__ . '/_layout.php';
admin_guard();
$pdo = db();

/**
 * Shopify product CSV importer.
 * Accepts the standard Shopify "products_export.csv" (Handle, Title, Body (HTML),
 * Type, Variant SKU, Variant Price, Variant Compare At Price, Variant Inventory Qty,
 * Image Src, Status, …). Products spanning multiple rows (variants / extra images)
 * are grouped by Handle; we import the first variant + first image into our
 * single-variant products table.
 */

function col(array $row, array $map, string $name): string {
    $i = $map[strtolower($name)] ?? null;
    return $i !== null && isset($row[$i]) ? trim((string)$row[$i]) : '';
}
function num($v): float { return (float)preg_replace('/[^0-9.\-]/', '', (string)$v); }

$report = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { http_response_code(403); die('Security check failed.'); }
    if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
        admin_flash('Please choose a CSV file to upload.');
        header('Location: /admin/import.php'); exit;
    }

    $deactivateMissing = isset($_POST['deactivate_missing']);
    $fh = fopen($_FILES['csv']['tmp_name'], 'r');
    $header = fgetcsv($fh);
    // Strip UTF-8 BOM from first header cell
    if ($header && isset($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

    $map = [];
    foreach (($header ?: []) as $i => $name) { $map[strtolower(trim($name))] = $i; }

    if (!isset($map['handle'])) {
        admin_flash('That does not look like a Shopify export (no "Handle" column found).');
        fclose($fh); header('Location: /admin/import.php'); exit;
    }

    // Group rows by Handle
    $groups = [];
    while (($row = fgetcsv($fh)) !== false) {
        if (count($row) === 1 && trim((string)$row[0]) === '') continue;
        $handle = col($row, $map, 'handle');
        if ($handle === '') continue;
        $groups[$handle][] = $row;
    }
    fclose($fh);

    $inserted = 0; $updated = 0; $skipped = 0; $errors = [];
    $seenSlugs = [];

    foreach ($groups as $handle => $rows) {
        // Main row = first row that carries a Title
        $main = $rows[0];
        foreach ($rows as $r) { if (col($r, $map, 'title') !== '') { $main = $r; break; } }

        $title = col($main, $map, 'title');
        if ($title === '') { $skipped++; continue; }

        // First non-empty image across the group
        $image = col($main, $map, 'image src');
        if ($image === '') {
            foreach ($rows as $r) { $img = col($r, $map, 'image src'); if ($img !== '') { $image = $img; break; } }
        }

        $slug = $handle;
        $sku  = col($main, $map, 'variant sku');
        if ($sku === '') $sku = 'SH-' . strtoupper(substr(md5($handle), 0, 8));

        $category = col($main, $map, 'type');
        if ($category === '') {
            $pc = col($main, $map, 'product category');
            if ($pc !== '') { $parts = explode('>', $pc); $category = trim(end($parts)); }
        }

        $price   = num(col($main, $map, 'variant price'));
        $compare = col($main, $map, 'variant compare at price');
        $compare = $compare === '' ? null : num($compare);
        if ($compare !== null && $compare <= $price) $compare = null; // ignore non-discount compare prices

        $inv = (int)num(col($main, $map, 'variant inventory qty'));
        $inStock = $inv > 0 ? 1 : 0;

        $status = strtolower(col($main, $map, 'status'));
        $published = strtolower(col($main, $map, 'published'));
        $active = 1;
        if ($status !== '') $active = ($status === 'active') ? 1 : 0;
        elseif ($published !== '') $active = ($published === 'true') ? 1 : 0;

        $desc = trim(html_entity_decode(strip_tags(col($main, $map, 'body (html)')), ENT_QUOTES, 'UTF-8'));
        if (mb_strlen($desc) > 2000) $desc = mb_substr($desc, 0, 2000);

        $seenSlugs[] = $slug;

        try {
            $existing = $pdo->prepare("SELECT id FROM products WHERE slug=?");
            $existing->execute([$slug]);
            $id = $existing->fetchColumn();

            if ($id) {
                $pdo->prepare("UPDATE products SET title=?, sku=?, category=?, price=?, compare_at_price=?,
                               inventory=?, in_stock=?, image_url=?, description=?, is_active=? WHERE id=?")
                    ->execute([$title,$sku,$category,$price,$compare,$inv,$inStock,$image,$desc,$active,$id]);
                $updated++;
            } else {
                $pdo->prepare("INSERT INTO products (sku,title,slug,category,price,compare_at_price,inventory,in_stock,image_url,description,is_active)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$sku,$title,$slug,$category,$price,$compare,$inv,$inStock,$image,$desc,$active]);
                $inserted++;
            }
        } catch (PDOException $ex) {
            // Likely a duplicate SKU — retry once with a uniquified SKU
            try {
                $sku2 = $sku . '-' . strtoupper(substr(md5($handle), 0, 4));
                $pdo->prepare("INSERT INTO products (sku,title,slug,category,price,compare_at_price,inventory,in_stock,image_url,description,is_active)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$sku2,$title,$slug,$category,$price,$compare,$inv,$inStock,$image,$desc,$active]);
                $inserted++;
            } catch (PDOException $ex2) {
                $errors[] = $handle . ': ' . $ex2->getMessage();
            }
        }
    }

    if ($deactivateMissing && $seenSlugs) {
        $ph = implode(',', array_fill(0, count($seenSlugs), '?'));
        $pdo->prepare("UPDATE products SET is_active=0 WHERE slug NOT IN ($ph)")->execute($seenSlugs);
    }

    $report = compact('inserted','updated','skipped','errors') + ['groups' => count($groups)];
}

admin_head('Import CSV', 'import');
?>
<h1>Import Shopify Products</h1>
<p class="sub">Upload your Shopify <code>products_export.csv</code>. Existing products are matched by Handle and updated; new ones are added.</p>

<?php if ($report): ?>
  <div class="alert ok">
    Done — <strong><?= $report['inserted'] ?></strong> added, <strong><?= $report['updated'] ?></strong> updated,
    <?= $report['skipped'] ?> skipped, from <?= $report['groups'] ?> products in the file.
  </div>
  <?php if (!empty($report['errors'])): ?>
    <div class="alert err"><strong><?= count($report['errors']) ?> row error(s):</strong>
      <ul style="margin:6px 0 0 18px"><?php foreach (array_slice($report['errors'],0,15) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <p><a class="btn copper" href="/admin/products.php">View products →</a></p>
<?php endif; ?>

<div class="card" style="padding:22px;max-width:620px">
  <form method="POST" action="/admin/import.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field">
      <label>Shopify CSV file</label>
      <input type="file" name="csv" accept=".csv,text/csv" required>
    </div>
    <div class="field">
      <label><input type="checkbox" name="deactivate_missing" value="1"> Hide products that are NOT in this file (full catalog sync)</label>
      <small class="hint">Leave unchecked to only add/update. Check this if the CSV is your complete catalog and anything missing should be de-listed.</small>
    </div>
    <button type="submit" class="btn copper">Upload &amp; Import</button>
  </form>
</div>

<h2>What gets imported</h2>
<div class="card" style="padding:18px;max-width:620px">
  <table>
    <thead><tr><th>Shopify column</th><th>→ Store field</th></tr></thead>
    <tbody>
      <tr><td>Handle</td><td>Product URL (slug)</td></tr>
      <tr><td>Title</td><td>Title</td></tr>
      <tr><td>Body (HTML)</td><td>Description (tags stripped)</td></tr>
      <tr><td>Type <span class="muted">(or Product Category)</span></td><td>Collection</td></tr>
      <tr><td>Variant SKU</td><td>SKU</td></tr>
      <tr><td>Variant Price</td><td>Price</td></tr>
      <tr><td>Variant Compare At Price</td><td>Compare-at price</td></tr>
      <tr><td>Variant Inventory Qty</td><td>Inventory / stock</td></tr>
      <tr><td>Image Src</td><td>Product image</td></tr>
      <tr><td>Status / Published</td><td>Active (visible) or hidden</td></tr>
    </tbody>
  </table>
  <p class="hint" style="margin-top:12px">Products with multiple variants are flattened to their first variant. You can fine-tune anything afterward on the Products page.</p>
</div>
<?php admin_foot(); ?>
