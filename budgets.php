<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = uid();

$month = $_GET['month'] ?? $_POST['budget_month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $cat = (int)($_POST['category_id'] ?? 0);
        $limit = $_POST['limit_amount'] ?? '';
        if (!q('SELECT id FROM categories WHERE id=? AND user_id=?', [$cat, $u])->fetch()) flash('Choose a category.', 'error');
        elseif (!is_numeric($limit) || $limit < 0 || $limit > 99999999) flash('Limit must be a positive number.', 'error');
        else {
            q('INSERT INTO budgets (user_id, category_id, budget_month, limit_amount) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE limit_amount=VALUES(limit_amount)', [$u, $cat, $month, (float)$limit]);
            flash('Budget saved.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM budgets WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $u]);
        flash('Budget deleted.');
    }
    redirect('budgets.php?month=' . urlencode($month));
}

$cats = q('SELECT id,name FROM categories WHERE user_id=? ORDER BY name', [$u])->fetchAll();
$rows = q("SELECT b.id, b.limit_amount, c.name, c.color_hex,
           (SELECT COALESCE(SUM(e.amount),0) FROM expenses e WHERE e.user_id=b.user_id AND e.category_id=b.category_id
             AND DATE_FORMAT(e.expense_date,'%Y-%m')=b.budget_month) AS spent
           FROM budgets b JOIN categories c ON c.id=b.category_id WHERE b.user_id=? AND b.budget_month=? ORDER BY c.name", [$u, $month])->fetchAll();
$title = 'Monthly Budgets';
require __DIR__ . '/includes/header.php';
?>
<form class="toolbar" method="get"><label style="margin:0">Month</label><input type="month" name="month" value="<?= e($month) ?>"><button class="btn sec">Show</button></form>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="budget_month" value="<?= e($month) ?>">
  <h2>Set budget for <?= e($month) ?></h2>
  <div class="form-grid">
    <div><label>Category *</label><select name="category_id" required><option value="">- choose -</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Monthly limit *</label><input type="number" step="0.01" min="0" name="limit_amount" required></div>
  </div><br><button class="btn">Save budget</button>
  <span class="muted">Saving again for the same category updates the limit.</span>
</form>
<div class="table-wrap"><table>
  <tr><th>Category</th><th>Limit</th><th>Spent</th><th>Remaining</th><th>Usage</th><th></th></tr>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">No budgets for this month yet.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r):
      $limit = (float)$r['limit_amount']; $spent = (float)$r['spent'];
      $pct = $limit > 0 ? min(100, $spent / $limit * 100) : ($spent > 0 ? 100 : 0); ?>
  <tr><td><span class="dot" style="background:<?= e($r['color_hex']) ?>"></span><?= e($r['name']) ?></td>
    <td><?= money($limit) ?></td><td><?= money($spent) ?></td>
    <td><?= $spent > $limit ? '<span class="badge bad">Over by ' . money($spent - $limit) . '</span>' : money($limit - $spent) ?></td>
    <td><div class="bar <?= $spent > $limit ? 'over' : '' ?>"><i style="width:<?= round($pct) ?>%"></i></div></td>
    <td><form class="inline" method="post" data-confirm="Delete this budget?"><?= csrf_field() ?><input type="hidden" name="budget_month" value="<?= e($month) ?>">
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
