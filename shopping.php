<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['item_name'] ?? '');
        $qty = $_POST['needed_quantity'] ?? '';
        $price = $_POST['estimated_price'] ?? '';
        $cat = (int)($_POST['category_id'] ?? 0);
        if ($name === '' || mb_strlen($name) > 150) flash('Enter an item name (max 150 characters).', 'error');
        elseif (!ctype_digit((string)$qty) || (int)$qty < 1) flash('Quantity must be 1 or more.', 'error');
        elseif (!is_numeric($price) || $price < 0 || $price > 99999999) flash('Price must be a positive number.', 'error');
        else {
            if ($cat && !q('SELECT id FROM categories WHERE id=? AND user_id=?', [$cat, $u])->fetch()) $cat = 0;
            q('INSERT INTO shopping_list (user_id, category_id, item_name, needed_quantity, estimated_price) VALUES (?,?,?,?,?)',
                [$u, $cat ?: null, $name, (int)$qty, (float)$price]);
            flash('Added to shopping list.');
        }
    } elseif ($action === 'restock') {
        // Add every low-stock inventory item that is not already on the open list
        $low = q('SELECT id, category_id, item_name, GREATEST(min_quantity - quantity, 1) AS need, unit_price FROM inventory_items
                  WHERE user_id=? AND quantity<=min_quantity
                  AND id NOT IN (SELECT item_id FROM shopping_list WHERE user_id=? AND is_purchased=0 AND item_id IS NOT NULL)', [$u, $u])->fetchAll();
        foreach ($low as $l) {
            q('INSERT INTO shopping_list (user_id, item_id, category_id, item_name, needed_quantity, estimated_price) VALUES (?,?,?,?,?,?)',
                [$u, $l['id'], $l['category_id'], $l['item_name'], (int)$l['need'], (float)$l['unit_price']]);
        }
        flash(count($low) ? count($low) . ' low-stock item(s) added.' : 'No new low-stock items to add.');
    } elseif ($action === 'toggle') {
        q('UPDATE shopping_list SET is_purchased = 1 - is_purchased WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('List updated.');
    } elseif ($action === 'delete') {
        q('DELETE FROM shopping_list WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('Removed from list.');
    }
    redirect('shopping.php');
}

$cats = q('SELECT id,name FROM categories WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$list = q('SELECT s.*, c.name AS cat_name FROM shopping_list s LEFT JOIN categories c ON c.id=s.category_id WHERE s.user_id=? ORDER BY s.is_purchased, s.id DESC', [$u])->fetchAll();
$est = (float)q('SELECT COALESCE(SUM(needed_quantity*estimated_price),0) FROM shopping_list WHERE user_id=? AND is_purchased=0', [$u])->fetchColumn();
$title = 'Shopping List';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Add to list</h2>
  <div class="form-grid">
    <div><label>Item *</label><input name="item_name" required maxlength="150"></div>
    <div><label>Quantity *</label><input type="number" min="1" name="needed_quantity" value="1" required></div>
    <div><label>Estimated price (each)</label><input type="number" step="0.01" min="0" name="estimated_price" value="0.00" required></div>
    <div><label>Category</label><select name="category_id"><option value="0">- none -</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  </div><br><button class="btn">Add</button>
</form>
<div class="toolbar">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="restock"><button class="btn sec">+ Add all low-stock items</button></form>
  <strong>Estimated cost of open items: <?= money($est) ?></strong>
</div>
<div class="table-wrap"><table>
  <tr><th>Item</th><th>Category</th><th>Qty</th><th>Est. total</th><th>Status</th><th></th></tr>
  <?php if (!$list): ?><tr><td colspan="6" class="empty">Your shopping list is empty.</td></tr><?php endif; ?>
  <?php foreach ($list as $s): ?>
  <tr style="<?= $s['is_purchased'] ? 'opacity:.55' : '' ?>">
    <td><?= $s['is_purchased'] ? '<s>' . e($s['item_name']) . '</s>' : e($s['item_name']) ?></td>
    <td><?= e($s['cat_name'] ?? '-') ?></td><td><?= (int)$s['needed_quantity'] ?></td>
    <td><?= money($s['needed_quantity'] * $s['estimated_price']) ?></td>
    <td><?= $s['is_purchased'] ? '<span class="badge ok">Purchased</span>' : '<span class="badge gray">To buy</span>' ?></td>
    <td style="white-space:nowrap">
      <form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="btn sm sec"><?= $s['is_purchased'] ? 'Undo' : 'Mark bought' ?></button></form>
      <form class="inline" method="post" data-confirm="Remove from list?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="btn sm danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
