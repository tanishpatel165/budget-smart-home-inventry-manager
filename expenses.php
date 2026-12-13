<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $t = trim($_POST['title'] ?? '');
        $amount = $_POST['amount'] ?? '';
        $date = valid_date($_POST['expense_date'] ?? '');
        $cat = (int)($_POST['category_id'] ?? 0);
        $item = (int)($_POST['item_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        if ($t === '' || mb_strlen($t) > 150) flash('Enter a title (max 150 characters).', 'error');
        elseif (!is_numeric($amount) || $amount < 0 || $amount > 99999999) flash('Amount must be a positive number.', 'error');
        elseif (!$date) flash('Choose a valid date.', 'error');
        elseif (mb_strlen($notes) > 255) flash('Notes are too long (max 255).', 'error');
        else {
            if ($cat && !q('SELECT id FROM categories WHERE id=? AND user_id=?', [$cat, $u])->fetch()) $cat = 0;
            if ($item && !q('SELECT id FROM inventory_items WHERE id=? AND user_id=?', [$item, $u])->fetch()) $item = 0;
            q('INSERT INTO expenses (user_id, category_id, item_id, title, amount, expense_date, notes) VALUES (?,?,?,?,?,?,?)',
                [$u, $cat ?: null, $item ?: null, $t, (float)$amount, $date, $notes ?: null]);
            flash('Expense added.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM expenses WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('Expense deleted.');
    }
    redirect('expenses.php');
}

$cats = q('SELECT id,name FROM categories WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$items = q('SELECT id,item_name FROM inventory_items WHERE user_id=? ORDER BY item_name', [$u])->fetchAll();
$exp = q('SELECT e.*, c.name AS cat_name, i.item_name FROM expenses e LEFT JOIN categories c ON c.id=e.category_id
          LEFT JOIN inventory_items i ON i.id=e.item_id WHERE e.user_id=? ORDER BY e.expense_date DESC, e.id DESC LIMIT 200', [$u])->fetchAll();
$total = (float)q('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=?', [$u])->fetchColumn();
$title = 'Expenses';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Add expense</h2>
  <div class="form-grid">
    <div><label>Title *</label><input name="title" required maxlength="150"></div>
    <div><label>Amount *</label><input type="number" step="0.01" min="0" name="amount" required></div>
    <div><label>Date *</label><input type="date" name="expense_date" required value="<?= date('Y-m-d') ?>"></div>
    <div><label>Category</label><select name="category_id"><option value="0">- none -</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Linked item</label><select name="item_id"><option value="0">- none -</option>
      <?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>"><?= e($i['item_name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Notes</label><input name="notes" maxlength="255"></div>
  </div><br><button class="btn">Add expense</button>
</form>
<p><strong>Total recorded:</strong> <?= money($total) ?></p>
<div class="table-wrap"><table>
  <tr><th>Date</th><th>Title</th><th>Category</th><th>Item</th><th>Amount</th><th></th></tr>
  <?php if (!$exp): ?><tr><td colspan="6" class="empty">No expenses yet. Add one above.</td></tr><?php endif; ?>
  <?php foreach ($exp as $x): ?>
  <tr><td><?= e($x['expense_date']) ?></td><td><?= e($x['title']) ?></td><td><?= e($x['cat_name'] ?? '-') ?></td><td><?= e($x['item_name'] ?? '-') ?></td>
    <td><?= money($x['amount']) ?></td>
    <td><form class="inline" method="post" data-confirm="Delete this expense?"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn sm danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
