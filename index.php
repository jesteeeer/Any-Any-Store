<?php
require 'config.php';

$last = $pdo->query('SELECT MAX(sale_datetime) FROM sales')->fetchColumn() ?: date('Y-m-d');
$from = $_GET['from'] ?? date('Y-m-01', strtotime($last));
$to   = $_GET['to']   ?? date('Y-m-d', strtotime($last));
$pay  = $_GET['pay']  ?? '';
$q    = trim($_GET['q'] ?? '');
foreach (['from', 'to'] as $k) {
    $d = DateTime::createFromFormat('Y-m-d', $$k);
    if (!$d || $d->format('Y-m-d') !== $$k) $$k = ($k === 'from') ? date('Y-m-01', strtotime($last)) : date('Y-m-d', strtotime($last));
}
if (!in_array($pay, ['Cash', 'GCash'], true)) $pay = '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 50;

$range = 's.sale_datetime >= ? AND s.sale_datetime < DATE_ADD(?, INTERVAL 1 DAY)';
if (strpos($dsn, 'sqlite') === 0) $range = str_replace('DATE_ADD(?, INTERVAL 1 DAY)', "date(?, '+1 day')", $range);
$rangeParams = [$from, $to];
$where = $range; $params = $rangeParams;
if ($pay !== '') { $where .= ' AND s.payment_method = ?'; $params[] = $pay; }
if ($q !== '' && ctype_digit(ltrim($q, '#'))) { $where .= ' AND s.sale_id = ?'; $params[] = (int)ltrim($q, '#'); }

$amount = 'i.quantity * i.unit_price - i.discount';
$st = $pdo->prepare("SELECT COUNT(DISTINCT s.sale_id) FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id WHERE $where");
$st->execute($params); $count = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT s.sale_id, s.sale_datetime, s.payment_method, s.customer_type,
                            SUM(i.quantity) AS units, SUM($amount) AS total
                     FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id
                     WHERE $where
                     GROUP BY s.sale_id, s.sale_datetime, s.payment_method, s.customer_type
                     ORDER BY s.sale_datetime DESC
                     LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($params); $rows = $st->fetchAll();
$pages = max(1, (int)ceil($count / $per));

$st = $pdo->prepare("SELECT s.payment_method AS k, COUNT(DISTINCT s.sale_id) AS n, SUM($amount) AS total
                     FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id WHERE $range GROUP BY s.payment_method ORDER BY total DESC");
$st->execute($rangeParams); $byPay = $st->fetchAll();
$st = $pdo->prepare("SELECT s.customer_type AS k, COUNT(DISTINCT s.sale_id) AS n, SUM($amount) AS total
                     FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id WHERE $range GROUP BY s.customer_type ORDER BY total DESC");
$st->execute($rangeParams); $byType = $st->fetchAll();
$st = $pdo->prepare("SELECT p.product_name, SUM(i.quantity) AS qty, SUM($amount) AS total
                     FROM sales s JOIN sale_items i ON i.sale_id = s.sale_id JOIN products p ON p.product_id = i.product_id
                     WHERE $range GROUP BY p.product_id, p.product_name ORDER BY total DESC LIMIT 5");
$st->execute($rangeParams); $topProducts = $st->fetchAll();
$lowStock = $pdo->query('SELECT product_id, product_name, stock, unit FROM products
                         WHERE is_active = 1 AND stock <= reorder_level ORDER BY stock, product_name LIMIT 6')->fetchAll();
$rangeTotal = array_sum(array_column($byPay, 'total'));
$rangeCount = array_sum(array_column($byPay, 'n'));

function link_with($changes) { $q = array_merge($_GET, $changes); unset($q['page']); return '?' . http_build_query($q); }

page_top('Sales', 'index.php');
?>
<div class="layout">
  <section aria-label="Sales">
    <div class="page-head">
      <h1>Sales</h1>
      <form method="get" class="range">
        <?php if ($pay !== ''): ?><input type="hidden" name="pay" value="<?= h($pay) ?>"><?php endif; ?>
        <label class="sr" for="q">Sale number</label>
        <input type="search" id="q" name="q" value="<?= h($q) ?>" placeholder="Sale #" inputmode="numeric">
        <label class="sr" for="from">From</label><input type="date" id="from" name="from" value="<?= h($from) ?>">
        <span class="to">to</span>
        <label class="sr" for="to">To</label><input type="date" id="to" name="to" value="<?= h($to) ?>">
        <button class="btn light">Show</button>
      </form>
    </div>

    <div class="chips" aria-label="Payment">
      <a class="chip <?= $pay === '' ? 'on' : '' ?>" href="<?= h(link_with(['pay' => ''])) ?>">All</a>
      <a class="chip <?= $pay === 'Cash' ? 'on' : '' ?>" href="<?= h(link_with(['pay' => 'Cash'])) ?>">Cash</a>
      <a class="chip <?= $pay === 'GCash' ? 'on' : '' ?>" href="<?= h(link_with(['pay' => 'GCash'])) ?>">GCash</a>
    </div>

    <div class="table-card"><table>
      <thead><tr><th>Sale</th><th>Date</th><th>Customer</th><th>Payment</th><th class="num">Total</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="empty">No sales found.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><b>#<?= (int)$r['sale_id'] ?></b></td>
          <td><?= h(date('M j, g:i A', strtotime($r['sale_datetime']))) ?></td>
          <td class="muted"><?= h($r['customer_type']) ?></td>
          <td><span class="pill <?= strtolower($r['payment_method']) ?>"><?= h($r['payment_method']) ?></span></td>
          <td class="num"><b><?= peso($r['total']) ?></b></td>
          <td><div class="row-actions">
            <a class="link" href="sale_form.php?id=<?= (int)$r['sale_id'] ?>">Edit</a>
            <form method="post" action="delete_sale.php" onsubmit="return confirm('Delete sale #<?= (int)$r['sale_id'] ?>?');">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['sale_id'] ?>">
              <button class="link danger">Delete</button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
      <?php $qs = $_GET; for ($p = 1; $p <= $pages; $p++): $qs['page'] = $p; ?>
        <a href="?<?= h(http_build_query($qs)) ?>" <?= $p === $page ? 'class="on" aria-current="page"' : '' ?>><?= $p ?></a>
      <?php endfor; ?>
    </nav>
    <?php endif; ?>
  </section>

  <aside class="side" aria-label="Summary">
    <div class="panel">
      <div class="total-box">
        <div class="label"><?= h(date('M j', strtotime($from))) ?> &ndash; <?= h(date('M j, Y', strtotime($to))) ?></div>
        <div class="value"><?= peso($rangeTotal) ?></div>
        <div class="meta"><?= number_format($rangeCount) ?> sales &middot; <?= $rangeCount ? peso($rangeTotal / $rangeCount) : peso(0) ?> average</div>
      </div>

      <div class="section-label">Payment</div>
      <?php foreach ($byPay as $r): ?>
        <div class="bar-row"><div class="top"><span><?= h($r['k']) ?></span><span><?= peso($r['total']) ?></span></div>
          <div class="bar"><i style="width:<?= $rangeTotal ? round($r['total'] / $rangeTotal * 100, 1) : 0 ?>%"></i></div></div>
      <?php endforeach; ?>

      <div class="section-label">Customer</div>
      <?php foreach ($byType as $r): ?>
        <div class="bar-row"><div class="top"><span><?= h($r['k']) ?></span><span><?= peso($r['total']) ?></span></div>
          <div class="bar"><i style="width:<?= $rangeTotal ? round($r['total'] / $rangeTotal * 100, 1) : 0 ?>%"></i></div></div>
      <?php endforeach; ?>

      <div class="section-label">Top products</div>
      <?php foreach ($topProducts as $p): ?>
        <div class="rank"><span><?= h($p['product_name']) ?><small><?= (int)$p['qty'] ?> sold</small></span><span><?= peso($p['total']) ?></span></div>
      <?php endforeach; ?>
      <?php if (!$topProducts): ?><p class="empty">No sales in this range.</p><?php endif; ?>

      <div class="section-label">Low stock</div>
      <?php foreach ($lowStock as $s): ?>
        <a class="rank stock-link" href="products.php?id=<?= (int)$s['product_id'] ?>"><span><?= h($s['product_name']) ?></span>
          <span class="<?= $s['stock'] <= 0 ? 'bad' : 'warn' ?>"><?= $s['stock'] <= 0 ? 'Out' : (int)$s['stock'] . ' left' ?></span></a>
      <?php endforeach; ?>
      <?php if (!$lowStock): ?><p class="muted" style="font-size:14px;margin:0">All products have enough stock.</p><?php endif; ?>

      <a class="btn block" href="sale_form.php" style="margin-top:18px">New sale</a>
    </div>
  </aside>
</div>
<?php page_bottom();