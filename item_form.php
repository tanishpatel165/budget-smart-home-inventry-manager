<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$item = null;
if ($id) {
    $item = q('SELECT * FROM inventory_items WHERE id=? AND user_id=?', [$id, $u])->fetch();
    if (!$item) { flash('Item not found.', 'error'); redirect('inventory.php'); }
}

$rooms = q('SELECT id,name FROM rooms WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$cats = q('SELECT id,name FROM categories WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$errors = [];
$f = $item ?: ['item_name' => '', 'room_id' => '', 'category_id' => '', 'quantity' => 1, 'min_quantity' => 1, 'unit' => 'pcs',
    'unit_price' => '0.00', 'purchase_date' => '', 'warranty_expiry' => '', 'expiry_date' => '', 'notes' => '', 'image_path' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['item_name'] = trim($_POST['item_name'] ?? '');
    $f['room_id'] = (int)($_POST['room_id'] ?? 0);
    $f['category_id'] = (int)($_POST['category_id'] ?? 0);
    $f['quantity'] = $_POST['quantity'] ?? '';
    $f['min_quantity'] = $_POST['min_quantity'] ?? '';
    $f['unit'] = trim($_POST['unit'] ?? '') ?: 'pcs';
    $f['unit_price'] = $_POST['unit_price'] ?? '';
    $f['purchase_date'] = $_POST['purchase_date'] ?? '';
    $f['warranty_expiry'] = $_POST['warranty_expiry'] ?? '';
    $f['expiry_date'] = $_POST['expiry_date'] ?? '';
    $f['notes'] = trim($_POST['notes'] ?? '');

    if ($f['item_name'] === '' || mb_strlen($f['item_name']) > 150) $errors[] = 'Item name is required (max 150 characters).';
    if (!ctype_digit((string)$f['quantity'])) $errors[] = 'Quantity must be a whole number (0 or more).';
    if (!ctype_digit((string)$f['min_quantity'])) $errors[] = 'Minimum quantity must be a whole number (0 or more).';
    if (!is_numeric($f['unit_price']) || $f['unit_price'] < 0 || $f['unit_price'] > 99999999) $errors[] = 'Unit price must be a positive number.';
    foreach (['purchase_date', 'warranty_expiry', 'expiry_date'] as $d) {
        if ($f[$d] !== '' && !valid_date($f[$d])) $errors[] = 'Invalid date in ' . str_replace('_', ' ', $d) . '.';
    }
    // Room/category must belong to this user
    if ($f['room_id'] && !q('SELECT id FROM rooms WHERE id=? AND user_id=?', [$f['room_id'], $u])->fetch()) $f['room_id'] = 0;
    if ($f['category_id'] && !q('SELECT id FROM categories WHERE id=? AND user_id=?', [$f['category_id'], $u])->fetch()) $f['category_id'] = 0;

    // Image upload (optional)
    $newImage = null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if ($file['error'] !== UPLOAD_ERR_OK) $errors[] = 'Image upload failed.';
        elseif ($file['size'] > 2 * 1024 * 1024) $errors[] = 'Image must be under 2 MB.';
        else {
            $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']) : '';
            if (!isset($allowed[$mime])) $errors[] = 'Only JPG, PNG, WEBP or GIF images are allowed.';
            else $newImage = ['tmp' => $file['tmp_name'], 'ext' => $allowed[$mime]];
        }
    }

    if (!$errors) {
        $imagePath = $f['image_path'];
        if ($newImage) {
            $name = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $newImage['ext'];
            if (move_uploaded_file($newImage['tmp'], __DIR__ . '/' . $name)) {
                if ($imagePath && is_file(__DIR__ . '/' . $imagePath)) @unlink(__DIR__ . '/' . $imagePath);
                $imagePath = $name;
            } else $errors[] = 'Could not save the image (check uploads folder permissions).';
        }
    }

    if (!$errors) {
        $vals = [
            $f['room_id'] ?: null, $f['category_id'] ?: null, $f['item_name'], (int)$f['quantity'], (int)$f['min_quantity'],
            $f['unit'], (float)$f['unit_price'], $f['purchase_date'] ?: null, $f['warranty_expiry'] ?: null,
            $f['expiry_date'] ?: null, $imagePath, $f['notes'] ?: null,
        ];
        if ($item) {
            q('UPDATE inventory_items SET room_id=?, category_id=?, item_name=?, quantity=?, min_quantity=?, unit=?, unit_price=?,
               purchase_date=?, warranty_expiry=?, expiry_date=?, image_path=?, notes=? WHERE id=? AND user_id=?', array_merge($vals, [$id, $u]));
            flash('Item updated.');
        } else {
            q('INSERT INTO inventory_items (room_id, category_id, item_name, quantity, min_quantity, unit, unit_price,
               purchase_date, warranty_expiry, expiry_date, image_path, notes, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$u]));
            flash('Item added.');
        }
        redirect('inventory.php');
    }
}

$title = $item ? 'Edit item' : 'Add item';
require __DIR__ . '/includes/header.php';
?>
<?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div><label>Item name *</label><input name="item_name" required maxlength="150" value="<?= e($f['item_name']) ?>"></div>
    <div><label>Room</label><select name="room_id"><option value="0">- none -</option>
      <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>" <?= $f['room_id'] == $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Category</label><select name="category_id"><option value="0">- none -</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $f['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Quantity (whole number)</label><input type="number" name="quantity" min="0" required value="<?= e($f['quantity']) ?>"></div>
    <div><label>Low-stock alert level</label><input type="number" name="min_quantity" min="0" required value="<?= e($f['min_quantity']) ?>"><small class="muted">When quantity falls to this number or below, the item shows as LOW STOCK (time to buy more). Example: rice 5 kg, alert at 2.</small></div>
    <div><label>Unit</label><select name="unit" id="unit">
      <?php foreach (array_unique(['pcs','kg','g','ltr','ml','dozen','packet','box','bottle','pair', $f['unit']]) as $un): ?>
        <option <?= $f['unit'] === $un ? 'selected' : '' ?>><?= e($un) ?></option>
      <?php endforeach; ?></select></div>
    <script>
    document.querySelector('[name=item_name]').addEventListener('input', function () {
      var n = this.value.toLowerCase(), u = 'pcs';
      if (/\b(rice|chawal|atta|wheat|dal|sugar)\b/.test(n)) u = 'kg';
      else if (/\b(milk|doodh|oil|tel)\b/.test(n)) u = 'ltr';
      else if (/\b(bananas?|kela|kele|eggs?|anda|ande)\b/.test(n)) u = 'dozen';
      document.getElementById('unit').value = u;
    });
    </script>
    <div><label>Unit price</label><input type="number" step="0.01" min="0" name="unit_price" required value="<?= e($f['unit_price']) ?>"></div>
    <div><label>Purchase date</label><input type="date" name="purchase_date" value="<?= e($f['purchase_date']) ?>"></div>
    <div><label>Warranty expiry</label><input type="date" name="warranty_expiry" value="<?= e($f['warranty_expiry']) ?>"></div>
    <div><label>Expiry date</label><input type="date" name="expiry_date" value="<?= e($f['expiry_date']) ?>"></div>
    <div><label>Photo (JPG/PNG/WEBP/GIF, max 2 MB)</label><input type="file" name="image" accept="image/*">
      <?php if ($f['image_path']): ?><img class="thumb" style="margin-top:6px" src="<?= e($f['image_path']) ?>" alt=""><?php endif; ?></div>
  </div>
  <div class="form-row" style="margin-top:14px"><label>Notes</label><textarea name="notes" rows="3"><?= e($f['notes']) ?></textarea></div>
  <button class="btn"><?= $item ? 'Save changes' : 'Add item' ?></button>
  <a class="btn sec" href="inventory.php">Cancel</a>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>