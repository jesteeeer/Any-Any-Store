<?php
require 'config.php';

// Default range: the month of the latest recorded sale
$last = $pdo->query('SELECT MAX(sale_datetime) FROM sales')->fetchColumn() ?: date('Y-m-d');
$from = $_GET['from'] ?? date('Y-m-01', strtotime($last));
$to   = $_GET['to']   ?? date('Y-m-d', strtotime($last));
$pay  = $_GET['pay']  ?? '';
foreach (['from', 'to'] as $k) {
    $d = DateTime::createFromFormat('Y-m-d', $$k);
    if (!$d || $d->format('Y-m-d') !== $$k) $$k = ($k === 'from') ? date('Y-m-01', strtotime($last)) : date('Y-m-d', strtotime($last));
}
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 50;

$where = 's.sale_datetime >= ? AND s.sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)';
$params = [$from, $to];
if (in_array($pay, ['Cash', 'GCash', 'Utang'], true)) { $where .= ' AND s.payment_method = ?'; $params[] = $pay; }
if (strpos($dsn, 'sqlite') === 0) $where = str_replace('DATE_ADD(?, INTERVAL 1 DAY)', "date(?, '+1 day')", $where);

$sum = $pdo->prepare("SELECT COUNT(DISTINCT s.sale_id) AS n, COALESCE(SUM(i.quantity*i.unit_price - i.discount),0) AS total
                      FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id WHERE $where");
$sum->execute($params); $sum = $sum->fetch();

$st = $pdo->prepare("SELECT s.sale_id, s.sale_datetime, s.payment_method, s.customer_type,
                            COUNT(i.sale_item_id) AS item_count, SUM(i.quantity*i.unit_price - i.discount) AS total
                     FROM sales s
                     JOIN sale_items i ON i.sale_id = s.sale_id
                     WHERE $where
                     GROUP BY s.sale_id, s.sale_datetime, s.payment_method, s.customer_type
                     ORDER BY s.sale_datetime DESC
                     LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($params); $rows = $st->fetchAll();
$pages = max(1, (int)ceil($sum['n'] / $per));

page_top('Sales', 'index.php');
?>
<h1>Sales</h1>
<div class="stats">
  <div><b><?= number_format($sum['n']) ?></b><span>Sales in range</span></div>
  <div><b><?= peso($sum['total']) ?></b><span>Total sales</span></div>
  <div><b><?= $sum['n'] ? peso($sum['total'] / $sum['n']) : peso(0) ?></b><span>Average per sale</span></div>
</div>

<form class="filter" method="get">
  <label>From <input type="date" name="from" value="<?= h($from) ?>"></label>
  <label>To <input type="date" name="to" value="<?= h($to) ?>"></label>
  <label>Payment
    <select name="pay">
      <option value="">All</option>
      <?php foreach (['Cash', 'GCash', 'Utang'] as $p): ?>
        <option <?= $pay === $p ? 'selected' : '' ?>><?= $p ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn ghost">Filter</button>
</form>

<div class="tablewrap"><table>
  <thead><tr><th>Sale #</th><th>Date and time</th><th>Customer type</th><th>Payment</th><th class="num">Items</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">No sales in this date range.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['sale_id'] ?></td>
      <td><?= h(date('M j, Y g:i A', strtotime($r['sale_datetime']))) ?></td>
      <td><?= h($r['customer_type']) ?></td>
      <td><span class="tag <?= strtolower($r['payment_method']) ?>"><?= h($r['payment_method']) ?></span></td>
      <td class="num"><?= (int)$r['item_count'] ?></td>
      <td class="num"><?= peso($r['total']) ?></td>
      <td class="actions">
        <a href="sale_form.php?id=<?= (int)$r['sale_id'] ?>">Edit</a>
        <form method="post" action="delete_sale.php" onsubmit="return confirm('Delete sale #<?= (int)$r['sale_id'] ?>?');">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['sale_id'] ?>">
          <button class="link danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<p class="pager">
  <?php $q = $_GET; for ($p = 1; $p <= $pages; $p++): $q['page'] = $p; ?>
    <a href="?<?= h(http_build_query($q)) ?>" <?= $p === $page ? 'class="on"' : '' ?>><?= $p ?></a>
  <?php endfor; ?>
</p>
<?php endif; ?>
<?php page_bottom();