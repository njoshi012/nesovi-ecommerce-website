<?php
require_once __DIR__ . '/_layout.php';
admin_guard();

const UPLOAD_DIR = __DIR__ . '/../assets/uploads';
const UPLOAD_URL = '/assets/uploads';
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

/** Detect a real image mime and return its extension, or null. */
function image_ext_from_data(string $data, array $allowed): ?string {
    $f = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_buffer($f, $data);
    finfo_close($f);
    return $allowed[$mime] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { http_response_code(403); die('Security check failed.'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'save_text') {
        foreach (['hero_headline','hero_subtext','hero_cta_text','hero_cta_link'] as $k) {
            setting_save($k, trim($_POST[$k] ?? ''));
        }
        admin_flash('Hero text saved.');
        header('Location: /admin/banner.php'); exit;
    }

    if ($action === 'upload') {
        $saved = [];
        foreach (['hero_desktop','hero_mobile'] as $field) {
            if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) continue;
            if ($_FILES[$field]['size'] > 6 * 1024 * 1024) { admin_flash('“' . $field . '” is over 6 MB.'); header('Location: /admin/banner.php'); exit; }
            $data = file_get_contents($_FILES[$field]['tmp_name']);
            $ext = image_ext_from_data($data, $allowed);
            if (!$ext) { admin_flash('“' . $field . '” is not a valid image (JPG/PNG/WEBP/GIF).'); header('Location: /admin/banner.php'); exit; }
            $name = $field . '-' . time() . '.' . $ext;
            file_put_contents(UPLOAD_DIR . '/' . $name, $data);
            setting_save($field, UPLOAD_URL . '/' . $name);
            $saved[] = $field;
        }
        admin_flash($saved ? 'Uploaded: ' . implode(', ', $saved) . '.' : 'No files selected.');
        header('Location: /admin/banner.php'); exit;
    }

    if ($action === 'fetch_url') {
        // Pull a banner from your live website by URL (desktop and/or mobile)
        foreach (['hero_desktop','hero_mobile'] as $field) {
            $url = trim($_POST[$field . '_url'] ?? '');
            if ($url === '') continue;
            $ctx = stream_context_create(['http' => ['timeout' => 15, 'user_agent' => 'NesoviBannerFetch/1.0']]);
            $data = @file_get_contents($url, false, $ctx);
            if ($data === false) { admin_flash('Could not download ' . $field . ' from that URL.'); header('Location: /admin/banner.php'); exit; }
            $ext = image_ext_from_data($data, $allowed);
            if (!$ext) { admin_flash('That URL for ' . $field . ' is not a valid image.'); header('Location: /admin/banner.php'); exit; }
            $name = $field . '-' . time() . '.' . $ext;
            file_put_contents(UPLOAD_DIR . '/' . $name, $data);
            setting_save($field, UPLOAD_URL . '/' . $name);
        }
        admin_flash('Fetched banner image(s) from URL.');
        header('Location: /admin/banner.php'); exit;
    }

    if ($action === 'clear') {
        $field = $_POST['field'] ?? '';
        if (in_array($field, ['hero_desktop','hero_mobile'], true)) { setting_save($field, ''); admin_flash('Removed ' . $field . '.'); }
        header('Location: /admin/banner.php'); exit;
    }
}

$desktop = setting('hero_desktop', '');
$mobile  = setting('hero_mobile', '');
admin_head('Hero Banner', 'banner');
$flash = admin_flash();
?>
<h1>Hero Banner</h1>
<p class="sub">Set the homepage hero. Upload separate desktop and mobile images, or pull them from your live website by URL. If no image is set, the homepage falls back to the text hero.</p>
<?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>

<div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start">
  <div class="card" style="flex:1;min-width:320px;padding:20px">
    <h2 style="margin-top:0">Upload images</h2>
    <form method="POST" action="/admin/banner.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload">
      <div class="field"><label>Desktop banner (wide, e.g. 1920×800)</label><input type="file" name="hero_desktop" accept="image/*"></div>
      <div class="field"><label>Mobile banner (tall/square, e.g. 900×1100)</label><input type="file" name="hero_mobile" accept="image/*"></div>
      <button class="btn copper" type="submit">Upload</button>
    </form>

    <h2>…or pull from live website by URL</h2>
    <form method="POST" action="/admin/banner.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="fetch_url">
      <div class="field"><label>Desktop image URL</label><input type="url" name="hero_desktop_url" placeholder="https://…/hero-desktop.jpg"></div>
      <div class="field"><label>Mobile image URL</label><input type="url" name="hero_mobile_url" placeholder="https://…/hero-mobile.jpg"></div>
      <button class="btn" type="submit">Fetch from URL</button>
    </form>
  </div>

  <div class="card" style="flex:1;min-width:320px;padding:20px">
    <h2 style="margin-top:0">Current banners</h2>
    <div class="field">
      <label>Desktop</label>
      <?php if ($desktop): ?>
        <img class="hero-preview" src="<?= e($desktop) ?>" alt="desktop banner">
        <form method="POST" action="/admin/banner.php" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><input type="hidden" name="field" value="hero_desktop"><button class="btn sm ghost">Remove</button></form>
      <?php else: ?><p class="hint">None set — using text hero.</p><?php endif; ?>
    </div>
    <div class="field">
      <label>Mobile</label>
      <?php if ($mobile): ?>
        <img class="hero-preview" style="max-width:220px" src="<?= e($mobile) ?>" alt="mobile banner">
        <form method="POST" action="/admin/banner.php" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><input type="hidden" name="field" value="hero_mobile"><button class="btn sm ghost">Remove</button></form>
      <?php else: ?><p class="hint">None set — desktop image (or text hero) is used on mobile.</p><?php endif; ?>
    </div>
  </div>
</div>

<div class="card" style="padding:20px;margin-top:20px;max-width:660px">
  <h2 style="margin-top:0">Hero text &amp; button</h2>
  <p class="hint" style="margin-top:0">Shown over the banner, or as the fallback text hero.</p>
  <form method="POST" action="/admin/banner.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_text">
    <div class="field"><label>Headline</label><input type="text" name="hero_headline" value="<?= e(setting('hero_headline','')) ?>"></div>
    <div class="field"><label>Sub-text</label><textarea name="hero_subtext" rows="2"><?= e(setting('hero_subtext','')) ?></textarea></div>
    <div style="display:flex;gap:14px">
      <div class="field" style="flex:1"><label>Button text</label><input type="text" name="hero_cta_text" value="<?= e(setting('hero_cta_text','')) ?>"></div>
      <div class="field" style="flex:1"><label>Button link</label><input type="text" name="hero_cta_link" value="<?= e(setting('hero_cta_link','')) ?>"></div>
    </div>
    <button class="btn copper" type="submit">Save text</button>
  </form>
</div>
<?php admin_foot(); ?>
