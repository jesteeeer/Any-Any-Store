<?php
require 'config.php';

$id = (int)($_GET['id'] ?? 0);
$sale = ['sale_datetime' => date('Y-m-d\TH:i'), 'customer_type' => 'Walk-in', 'payment_method' => 'Cash'];
$lines = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM sales WHERE sale_id = ?'); $st->execute([$id]);
    $sale = $st->fetch();
    if (!$sale) { flash('Sale not found.'); header('Location: index.php'); exit; }
    $sale['sale_datetime'] = date('Y-m-d\TH:i', strtotime($sale['sale_datetime']));
    if (!in_array($sale['payment_method'], ['Cash', 'GCash'], true)) $sale['payment_method'] = 'Cash';
    $st = $pdo->prepare('SELECT product_id, quantity, unit_price, discount FROM sale_items WHERE sale_id = ? ORDER BY sale_item_id');
    $st->execute([$id]); $lines = $st->fetchAll();
}

$products = $pdo->query('SELECT p.product_id, p.product_code, p.product_name, p.unit, p.selling_price, p.is_active, p.stock, p.reorder_level,
                                c.category_id, c.category_name
                         FROM products p JOIN categories c ON c.category_id = p.category_id
                         ORDER BY c.category_id, p.product_name')->fetchAll();
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id')->fetchAll();
$top = $pdo->query('SELECT product_id FROM sale_items GROUP BY product_id ORDER BY SUM(quantity) DESC LIMIT 8')
           ->fetchAll(PDO::FETCH_COLUMN);

$inThisSale = [];
foreach ($lines as $l) $inThisSale[(int)$l['product_id']] = ($inThisSale[(int)$l['product_id']] ?? 0) + (int)$l['quantity'];
$productData = [];
foreach ($products as $p) {
    $pid = (int)$p['product_id'];
    $productData[$pid] = ['name' => $p['product_name'], 'unit' => $p['unit'], 'price' => (float)$p['selling_price'],
                          'avail' => max(0, (int)$p['stock']) + ($inThisSale[$pid] ?? 0)];
}
$initialLines = array_map(fn($l) => [
    'id' => (int)$l['product_id'], 'qty' => (int)$l['quantity'],
    'price' => (float)$l['unit_price'], 'disc' => (float)$l['discount'],
], $lines);

page_top($id ? 'Edit Sale' : 'New Sale', 'sale_form.php');
?>
<div class="layout">
  <section aria-label="Products">
    <div class="page-head">
      <h1><?= $id ? 'Edit sale #' . $id : 'New sale' ?></h1>
      <label class="search"><span class="sr">Search products</span>
        <input type="search" id="search" placeholder="Search products" autocomplete="off"></label>
    </div>

    <div class="chips" aria-label="Filter">
      <button type="button" class="chip on" data-cat="all">All</button>
      <button type="button" class="chip" data-cat="top">Best sellers</button>
      <?php foreach ($categories as $c): ?>
        <button type="button" class="chip" data-cat="<?= (int)$c['category_id'] ?>"><?= h($c['category_name']) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="grid">
      <?php foreach ($products as $p): if (!$p['is_active']) continue;
            $avail = $productData[(int)$p['product_id']]['avail']; ?>
        <button type="button" class="item<?= $avail <= 0 ? ' out' : '' ?>" data-id="<?= (int)$p['product_id'] ?>" data-cat="<?= (int)$p['category_id'] ?>"
                data-top="<?= in_array($p['product_id'], $top) ? 1 : 0 ?>" style="--c:<?= category_color($p['category_id']) ?>"
                data-search="<?= h(strtolower($p['product_name'] . ' ' . $p['product_code'] . ' ' . $p['category_name'])) ?>">
          <span class="name"><?= h($p['product_name']) ?></span>
          <span class="price"><?= peso($p['selling_price']) ?><small><?= h($p['unit']) ?></small></span>
          <?php if ($avail <= 0): ?><span class="sub bad">Out of stock</span>
          <?php elseif ($avail <= $p['reorder_level']): ?><span class="sub warn">Only <?= $avail ?> left</span><?php endif; ?>
          <span class="qty-badge" hidden></span>
        </button>
      <?php endforeach; ?>
      <p class="none" id="none" hidden>No products found.</p>
    </div>
  </section>

  <aside class="side" aria-label="Order">
    <form method="post" action="save_sale.php" id="saleForm" class="panel">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="panel-title"><h2>Order</h2><button type="button" class="link" id="clearAll" hidden>Clear</button></div>

      <div id="lines" class="lines"></div>
      <p class="empty" id="emptyOrder">Tap a product to add it.</p>
      <p class="stock-note" id="stockNote" role="status" hidden></p>

      <div class="totals">
        <div id="discRow" hidden><span>Discount</span><span id="discTotal"></span></div>
        <div class="grand"><span>Total</span><span id="grand">&#8369;0.00</span></div>
      </div>

      <fieldset class="seg">
        <legend>Customer</legend>
        <div class="track">
          <?php foreach (['Walk-in', 'Suki', 'Reseller'] as $c): ?>
            <label><input type="radio" name="customer_type" value="<?= $c ?>" <?= $sale['customer_type'] === $c ? 'checked' : '' ?>><span><?= $c ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset class="seg">
        <legend>Payment</legend>
        <div class="track">
          <?php foreach (['Cash', 'GCash'] as $p): ?>
            <label><input type="radio" name="payment_method" value="<?= $p ?>" <?= $sale['payment_method'] === $p ? 'checked' : '' ?>><span><?= $p ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <label class="field">Date and time
        <input type="datetime-local" name="sale_datetime" id="saleWhen" value="<?= h($sale['sale_datetime']) ?>" required<?= $id ? '' : ' data-default-now="1"' ?>>
      </label>

      <div id="hidden"></div>
      <div class="actions-col">
        <button class="btn block" id="saveBtn" disabled><?= $id ? 'Save changes' : 'Save sale' ?></button>
        <a href="index.php" class="link">Cancel</a>
      </div>
    </form>
  </aside>
</div>

<script>
(function () {
  const PRODUCTS = <?= json_encode($productData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const lines = new Map();
  <?= json_encode($initialLines) ?>.forEach(l => lines.set(l.id, {qty: l.qty, price: l.price, disc: l.disc, open: false}));

  const $ = s => document.querySelector(s);
  const fmt = n => '₱' + n.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  const when = $('#saleWhen');
  if (when.dataset.defaultNow) {
    const d = new Date(), p = n => String(n).padStart(2, '0');
    when.value = `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
  }

  const avail = id => (PRODUCTS[id] ? PRODUCTS[id].avail : 0);
  let note = '';
  function add(id) {
    const l = lines.get(id), have = l ? l.qty : 0;
    if (have + 1 > avail(id)) {
      note = avail(id) <= 0 ? `${PRODUCTS[id].name} is out of stock.` : `Only ${avail(id)} ${PRODUCTS[id].unit} of ${PRODUCTS[id].name} in stock.`;
      render(); return;
    }
    note = '';
    if (l) l.qty += 1; else lines.set(id, {qty: 1, price: PRODUCTS[id].price, disc: 0, open: false});
    render();
  }

  function render() {
    const box = $('#lines');
    let total = 0, disc = 0;
    box.innerHTML = '';
    lines.forEach((l, id) => {
      const p = PRODUCTS[id] || {name: 'Product #' + id, unit: ''};
      const gross = l.qty * l.price, d = Math.min(l.disc, gross);
      total += gross - d; disc += d;
      const row = document.createElement('div');
      row.className = 'line';
      row.innerHTML = `
        <span class="lname">${esc(p.name)}</span>
        <span class="stepper">
          <button type="button" class="minus" aria-label="Less">−</button>
          <input type="number" class="q" min="1" step="1" value="${l.qty}" aria-label="Quantity">
          <button type="button" class="plus" aria-label="More">+</button>
        </span>
        <span class="lamt">${fmt(gross - d)}</span>
        <span class="lprice">${fmt(l.price)} each${d ? ' · less ' + fmt(d) : ''} ·
          <button type="button" class="link toggle">${l.open ? 'done' : 'edit'}</button></span>
        <button type="button" class="link rm" aria-label="Remove ${esc(p.name)}">×</button>
        ${l.open ? `<div class="edit">
          <label>Price each <input type="number" class="price" min="0" step="0.01" value="${l.price}"></label>
          <label>Discount <input type="number" class="disc" min="0" step="0.01" value="${l.disc}"></label></div>` : ''}`;
      row.querySelector('.minus').onclick = () => { if (l.qty > 1) l.qty--; else lines.delete(id); render(); };
      row.querySelector('.plus').onclick = () => { add(id); };
      row.querySelector('.rm').onclick = () => { lines.delete(id); render(); };
      row.querySelector('.toggle').onclick = () => { l.open = !l.open; render(); };
      row.querySelector('.q').onchange = e => {
        const want = Math.max(1, parseInt(e.target.value) || 1);
        l.qty = Math.min(want, Math.max(1, avail(id)));
        note = want > l.qty ? `Only ${avail(id)} ${p.unit} of ${p.name} in stock.` : '';
        render();
      };
      if (l.open) {
        row.querySelector('.price').onchange = e => { l.price = Math.max(0, parseFloat(e.target.value) || 0); render(); };
        row.querySelector('.disc').onchange = e => { l.disc = Math.max(0, parseFloat(e.target.value) || 0); render(); };
      }
      box.appendChild(row);
    });
    $('#stockNote').textContent = note; $('#stockNote').hidden = !note;
    $('#emptyOrder').hidden = lines.size > 0;
    $('#clearAll').hidden = lines.size === 0;
    $('#discRow').hidden = disc === 0;
    $('#discTotal').textContent = '−' + fmt(disc);
    $('#grand').textContent = fmt(total);
    $('#saveBtn').disabled = lines.size === 0;
    document.querySelectorAll('.item').forEach(c => {
      const l = lines.get(+c.dataset.id), b = c.querySelector('.qty-badge');
      b.hidden = !l; if (l) b.textContent = l.qty;
      c.classList.toggle('in', !!l);
    });
  }
  $('#clearAll').onclick = () => { lines.clear(); render(); };

  document.querySelectorAll('.item').forEach(c => c.addEventListener('click', () => add(+c.dataset.id)));
  let cat = 'all';
  function filter() {
    const q = $('#search').value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.item').forEach(c => {
      const ok = (cat === 'all' || (cat === 'top' ? c.dataset.top === '1' : c.dataset.cat === cat))
                 && (!q || c.dataset.search.includes(q));
      c.hidden = !ok; if (ok) shown++;
    });
    $('#none').hidden = shown > 0;
  }
  document.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.chip').forEach(x => x.classList.remove('on'));
    b.classList.add('on'); cat = b.dataset.cat; filter();
  }));
  $('#search').addEventListener('input', filter);

  $('#saleForm').addEventListener('submit', e => {
    if (!lines.size) { e.preventDefault(); return; }
    const h = $('#hidden'); h.innerHTML = '';
    lines.forEach((l, id) => {
      [['product_id[]', id], ['quantity[]', l.qty], ['unit_price[]', l.price], ['discount[]', l.disc]].forEach(([n, v]) => {
        const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; h.appendChild(i);
      });
    });
  });

  render();
})();
</script>
<?php page_bottom();