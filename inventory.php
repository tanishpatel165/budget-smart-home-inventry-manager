<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

// Delete (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $row = q('SELECT image_path FROM inventory_items WHERE id=? AND user_id=?', [$id, $u])->fetch();
    if ($row) {
        q('DELETE FROM inventory_items WHERE id=? AND user_id=?', [$id, $u]);
        if ($row['image_path'] && is_file(__DIR__ . '/' . $row['image_path'])) @unlink(__DIR__ . '/' . $row['image_path']);
        flash('Item deleted.');
    } else flash('Item not found.', 'error');
    redirect('inventory.php');
}

$search = trim($_GET['s'] ?? '');
$roomF = (int)($_GET['room'] ?? 0);
$catF = (int)($_GET['cat'] ?? 0);

$sql = 'SELECT i.*, r.name AS room_name, c.name AS cat_name FROM inventory_items i
        LEFT JOIN rooms r ON r.id=i.room_id LEFT JOIN categories c ON c.id=i.category_id WHERE i.user_id=?';
$params = [$u];
if ($search !== '') { $sql .= ' AND i.item_name LIKE ?'; $params[] = '%' . $search . '%'; }
if ($roomF) { $sql .= ' AND i.room_id=?'; $params[] = $roomF; }
if ($catF) { $sql .= ' AND i.category_id=?'; $params[] = $catF; }
$sql .= ' ORDER BY i.item_name';
$items = q($sql, $params)->fetchAll();
$rooms = q('SELECT id,name FROM rooms WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$cats = q('SELECT id,name FROM categories WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$today = date('Y-m-d');
$title = 'Inventory';
require __DIR__ . '/includes/header.php';
?>
<form class="toolbar" method="get">
  <input name="s" placeholder="Search item..." value="<?= e($search) ?>">
  <select name="room"><option value="0">All rooms</option>
    <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>" <?= $roomF == $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select>
  <select name="cat"><option value="0">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $catF == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="btn sec">Filter</button>
  <a class="btn" href="item_form.php">+ Add item</a>
</form>

<div class="table-wrap">
<table>
  <tr><th></th><th>Item</th><th>Room</th><th>Category</th><th>Qty</th><th>Unit price</th><th>Expiry</th><th>Status</th><th></th></tr>
  <?php if (!$items): ?><tr><td colspan="9" class="empty">No items found. <a href="item_form.php">Add an item</a>.</td></tr><?php endif; ?>
  <?php foreach ($items as $i): ?>
  <tr>
    <td><?php if ($i['image_path']): ?><img class="thumb" src="<?= e($i['image_path']) ?>" alt=""><?php else: ?><div class="thumb"></div><?php endif; ?></td>
    <td><strong><?= e($i['item_name']) ?></strong></td>
    <td><?= e($i['room_name'] ?? '-') ?></td>
    <td><?= e($i['cat_name'] ?? '-') ?></td>
    <td><?= (int)$i['quantity'] ?> <?= e($i['unit']) ?></td>
    <td><?= money($i['unit_price']) ?></td>
    <td><?= e($i['expiry_date'] ?? '-') ?></td>
    <td>
      <?php if ($i['expiry_date'] && $i['expiry_date'] < $today): ?><span class="badge bad">Expired</span>
      <?php elseif ($i['quantity'] <= $i['min_quantity']): ?><span class="badge low">Low stock</span>
      <?php else: ?><span class="badge ok">OK</span><?php endif; ?>
    </td>
    <td style="white-space:nowrap">
      <a class="btn sm sec" href="item_form.php?id=<?= (int)$i['id'] ?>">Edit</a>
      <form class="inline" method="post" data-confirm="Delete this item?"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
        <button class="btn sm danger">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
