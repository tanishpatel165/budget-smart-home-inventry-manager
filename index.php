<?php
$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
$u = uid();
$month = date('Y-m');

$totalItems = (int)q('SELECT COUNT(*) FROM inventory_items WHERE user_id=?', [$u])->fetchColumn();
$totalValue = (float)q('SELECT COALESCE(SUM(quantity*unit_price),0) FROM inventory_items WHERE user_id=?', [$u])->fetchColumn();
$lowStock = (int)q('SELECT COUNT(*) FROM inventory_items WHERE user_id=? AND quantity<=min_quantity', [$u])->fetchColumn();
$expiring = (int)q('SELECT COUNT(*) FROM inventory_items WHERE user_id=? AND expiry_date IS NOT NULL AND expiry_date<=DATE_ADD(CURDATE(), INTERVAL 30 DAY)', [$u])->fetchColumn();
$warranty = (int)q('SELECT COUNT(*) FROM inventory_items WHERE user_id=? AND warranty_expiry IS NOT NULL AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)', [$u])->fetchColumn();
$spent = (float)q("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND DATE_FORMAT(expense_date,'%Y-%m')=?", [$u, $month])->fetchColumn();
$budget = (float)q('SELECT COALESCE(SUM(limit_amount),0) FROM budgets WHERE user_id=? AND budget_month=?', [$u, $month])->fetchColumn();
$shopOpen = (int)q('SELECT COUNT(*) FROM shopping_list WHERE user_id=? AND is_purchased=0', [$u])->fetchColumn();

$recent = q('SELECT i.*, r.name AS room_name FROM inventory_items i LEFT JOIN rooms r ON r.id=i.room_id WHERE i.user_id=? ORDER BY i.id DESC LIMIT 5', [$u])->fetchAll();
$alerts = q('SELECT item_name, quantity, min_quantity, unit, expiry_date FROM inventory_items WHERE user_id=? AND (quantity<=min_quantity OR (expiry_date IS NOT NULL AND expiry_date<=DATE_ADD(CURDATE(), INTERVAL 30 DAY))) ORDER BY expiry_date IS NULL, expiry_date LIMIT 8', [$u])->fetchAll();
$byRoom = q('SELECT COALESCE(r.name, "No room") AS name, COUNT(*) AS cnt, COALESCE(SUM(i.quantity*i.unit_price),0) AS val FROM inventory_items i LEFT JOIN rooms r ON r.id=i.room_id WHERE i.user_id=? GROUP BY r.id, r.name ORDER BY val DESC LIMIT 6', [$u])->fetchAll();
$maxVal = 0; foreach ($byRoom as $b) { $maxVal = max($maxVal, (float)$b['val']); }
?>
<div class="hero">
  <div class="hero-text">
    <div class="hero-kicker">Hello, <?= e($_SESSION['user_name']) ?> &#128075;</div>
    <h2>Welcome to the Budget Friendly Smart Home Inventory Manager System</h2>
    <p>Track what you have, refill before you run out, and stay inside your monthly budget.</p>
    <div class="hero-actions">
      <a class="btn light" href="item_form.php">+ Add item</a>
      <a class="btn ghost" href="expenses.php">+ Add expense</a>
      <a class="btn ghost" href="shopping.php">Shopping list</a>
    </div>
  </div>
  <div class="hero-emoji">&#127968;</div>
</div>

<div class="cards">
  <a class="card stat link" href="inventory.php"><div class="label">&#128230; Total items</div><div class="value" data-count="<?= $totalItems ?>"><?= $totalItems ?></div></a>
  <a class="card stat link" href="inventory.php"><div class="label">&#128176; Inventory value</div><div class="value"><?= money($totalValue) ?></div></a>
  <a class="card stat link <?= $lowStock ? 'warn' : '' ?>" href="inventory.php?low=1"><div class="label">&#9888; Low stock (click to view)</div><div class="value" data-count="<?= $lowStock ?>"><?= $lowStock ?></div></a>
  <a class="card stat link <?= $expiring ? 'bad' : '' ?>" href="inventory.php?exp=1"><div class="label">&#8987; Expired / expiring in 30 days</div><div class="value" data-count="<?= $expiring ?>"><?= $expiring ?></div></a>
  <a class="card stat link" href="inventory.php"><div class="label">&#128737; Warranty ending in 30 days</div><div class="value" data-count="<?= $warranty ?>"><?= $warranty ?></div></a>
  <a class="card stat link" href="shopping.php"><div class="label">&#128722; Shopping list (open)</div><div class="value" data-count="<?= $shopOpen ?>"><?= $shopOpen ?></div></a>
</div>

<div class="card howto">
  <strong>How low stock works:</strong> every item has a <em>low-stock alert level</em>. When the quantity you have falls to that level or below,
  the item is marked <span class="badge low">Low stock</span>. Example: rice 5 kg with alert level 2 is fine; at 2 kg it becomes low stock and you should buy more.
</div>

<div class="card">
  <h2>This month (<?= e(date('F Y')) ?>)</h2>
  <p>Spent <strong><?= money($spent) ?></strong> of <strong><?= money($budget) ?></strong> budget.
  <?php if ($budget <= 0): ?><span class="muted">No budget set yet — <a href="budgets.php">set one</a>.</span><?php endif; ?></p>
  <?php if ($budget > 0): $pct = min(100, $spent / $budget * 100); ?>
    <div class="bar <?= $spent > $budget ? 'over' : '' ?>"><i style="width:<?= round($pct) ?>%"></i></div>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Inventory value by room</h2>
  <?php if (!$byRoom): ?><div class="empty">Add items to see which room holds the most value.</div>
  <?php else: foreach ($byRoom as $b): $w = $maxVal > 0 ? round($b['val'] / $maxVal * 100) : 0; ?>
    <div class="rowbar"><span class="rb-name"><?= e($b['name']) ?> <small class="muted">(<?= (int)$b['cnt'] ?> items)</small></span>
      <div class="bar"><i style="width:<?= $w ?>%"></i></div><span class="rb-val"><?= money($b['val']) ?></span></div>
  <?php endforeach; endif; ?>
</div>

<div class="grid2">
  <div class="card">
    <h2>Needs attention</h2>
    <?php if (!$alerts): ?><div class="empty">Nothing needs attention. 🎉</div>
    <?php else: ?><table><tr><th>Item</th><th>Qty</th><th>Expiry</th></tr>
      <?php foreach ($alerts as $a): ?>
        <tr><td><?= e($a['item_name']) ?></td>
        <td><?= (int)$a['quantity'] ?> <?= e($a['unit']) ?> <?= $a['quantity'] <= $a['min_quantity'] ? '<span class="badge low">low</span>' : '' ?></td>
        <td><?= e($a['expiry_date'] ?? '-') ?></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
  </div>
  <div class="card">
    <h2>Recently added</h2>
    <?php if (!$recent): ?><div class="empty">No items yet. <a href="item_form.php">Add your first item</a>.</div>
    <?php else: ?><table><tr><th>Item</th><th>Room</th><th>Qty</th></tr>
      <?php foreach ($recent as $r): ?>
        <tr><td><?= e($r['item_name']) ?></td><td><?= e($r['room_name'] ?? '-') ?></td><td><?= (int)$r['quantity'] ?></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
