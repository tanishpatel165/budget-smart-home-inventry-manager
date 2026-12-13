<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $color = $_POST['color_hex'] ?? '#0F766E';
        if ($name === '' || mb_strlen($name) > 80) flash('Enter a category name (max 80 characters).', 'error');
        elseif (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) flash('Invalid colour.', 'error');
        elseif (q('SELECT id FROM categories WHERE user_id=? AND name=?', [$u, $name])->fetch()) flash('That category already exists.', 'error');
        else { q('INSERT INTO categories (user_id, name, color_hex) VALUES (?,?,?)', [$u, $name, strtoupper($color)]); flash('Category added.'); }
    } elseif ($action === 'delete') {
        q('DELETE FROM categories WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('Category deleted. Its budgets were removed; items and expenses are kept without a category.');
    }
    redirect('categories.php');
}

$cats = q('SELECT c.*, (SELECT COUNT(*) FROM inventory_items i WHERE i.category_id=c.id) AS item_count FROM categories c WHERE c.user_id=? ORDER BY c.name', [$u])->fetchAll();
$title = 'Categories';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Add category</h2>
  <div class="form-grid">
    <div><label>Name *</label><input name="name" required maxlength="80"></div>
    <div><label>Colour</label><input type="color" name="color_hex" value="#0f766e" style="height:40px;padding:3px"></div>
  </div><br><button class="btn">Add category</button>
</form>
<div class="table-wrap"><table>
  <tr><th>Category</th><th>Items</th><th></th></tr>
  <?php if (!$cats): ?><tr><td colspan="3" class="empty">No categories yet. Add one above.</td></tr><?php endif; ?>
  <?php foreach ($cats as $c): ?>
  <tr><td><span class="dot" style="background:<?= e($c['color_hex']) ?>"></span><strong><?= e($c['name']) ?></strong></td><td><?= (int)$c['item_count'] ?></td>
    <td><form class="inline" method="post" data-confirm="Delete this category? Its monthly budgets will also be deleted."><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn sm danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
