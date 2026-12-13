<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '' || mb_strlen($name) > 80 || mb_strlen($desc) > 255) flash('Enter a room name (max 80) and description (max 255).', 'error');
        elseif (q('SELECT id FROM rooms WHERE user_id=? AND name=?', [$u, $name])->fetch()) flash('That room already exists.', 'error');
        else { q('INSERT INTO rooms (user_id, name, description) VALUES (?,?,?)', [$u, $name, $desc ?: null]); flash('Room added.'); }
    } elseif ($action === 'delete') {
        q('DELETE FROM rooms WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('Room deleted. Its items are kept but now have no room.');
    }
    redirect('rooms.php');
}

$rooms = q('SELECT r.*, (SELECT COUNT(*) FROM inventory_items i WHERE i.room_id=r.id) AS item_count FROM rooms r WHERE r.user_id=? ORDER BY r.name', [$u])->fetchAll();
$title = 'Rooms';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Add room</h2>
  <div class="form-grid">
    <div><label>Name *</label><input name="name" required maxlength="80"></div>
    <div><label>Description</label><input name="description" maxlength="255"></div>
  </div><br><button class="btn">Add room</button>
</form>
<div class="table-wrap"><table>
  <tr><th>Room</th><th>Description</th><th>Items</th><th></th></tr>
  <?php if (!$rooms): ?><tr><td colspan="4" class="empty">No rooms yet. Add one above.</td></tr><?php endif; ?>
  <?php foreach ($rooms as $r): ?>
  <tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['description'] ?? '-') ?></td><td><?= (int)$r['item_count'] ?></td>
    <td><form class="inline" method="post" data-confirm="Delete this room? Items stay but lose their room."><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
