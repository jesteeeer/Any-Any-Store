<?php
require 'config.php';

$rows = $pdo->query('SELECT p.*, c.category_name
                     FROM products p JOIN categories c ON c.category_id = p.category_id
                     ORDER BY p.category_id, p.product_name')->fetchAll();
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id')->fetchAll();
$suppliers  = $pdo->query('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

$data = [];
foreach ($rows as $r) {
    $data[(int)$r['product_id']] = [
        'code' => $r['product_code'], 'name' => $r['product_name'], 'category' => (int)$r['category_id'],
        'supplier' => (int)$r['supplier_id'], 'unit' => $r['unit'], 'cost' => (float)$r['cost_price'],
        'price' => (float)$r['selling_price'], 'reorder' => (int)$r['reorder_level'], 'active' => (int)$r['is_active'],
        'stock' => (int)$r['stock'],
    ];
}
$lowCount = count(array_filter($rows, fn($r) => $r['is_active'] && $r['stock'] <= $r['reorder_level']));
$selected = (int)($_GET['id'] ?? 0);
if (!isset($data[$selected])) $selected = 0;

page_top('Products', 'products.php');
?>
<div class="layout">
  <section aria-label="Products">
    <div class="page-head">
      <h1>Products <span class="muted" style="font-size:15px;font-weight:400"><?= count($rows) ?></span></h1>
      <label class="search"><span class="sr">Search products</span>
        <input type="search" id="search" placeholder="Search products" autocomplete="off"></label>
    </div>

    <div class="chips" aria-label="Categories">
      <button type="button" class="chip on" data-cat="all">All</button>
      <button type="button" class="chip" data-cat="low">Low stock<?= $lowCount ? ' (' . $lowCount . ')' : '' ?></button>
      <?php foreach ($categories as $c): ?>
        <button type="button" class="chip" data-cat="<?= (int)$c['category_id'] ?>"><?= h($c['category_name']) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="grid">
      <?php foreach ($rows as $r):
            $m = $r['selling_price'] > 0 ? ($r['selling_price'] - $r['cost_price']) / $r['selling_price'] * 100 : 0; ?>
        <?php $low = $r['is_active'] && $r['stock'] <= $r['reorder_level']; ?>
        <button type="button" class="item<?= $r['is_active'] ? '' : ' off' ?><?= (int)$r['product_id'] === $selected ? ' selected' : '' ?>"
                data-id="<?= (int)$r['product_id'] ?>" data-cat="<?= (int)$r['category_id'] ?>" data-low="<?= $low ? 1 : 0 ?>" style="--c:<?= category_color($r['category_id']) ?>"
                data-search="<?= h(strtolower($r['product_name'] . ' ' . $r['product_code'] . ' ' . $r['category_name'])) ?>">
          <span class="name"><?= h($r['product_name']) ?></span>
          <span class="price"><?= peso($r['selling_price']) ?><small><?= h($r['unit']) ?></small></span>
          <?php if (!$r['is_active']): ?><span class="sub">Inactive</span>
          <?php elseif ((int)$r['stock'] <= 0): ?><span class="sub bad">Out of stock</span>
          <?php elseif ($low): ?><span class="sub warn">Low stock &middot; <?= (int)$r['stock'] ?> left</span>
          <?php else: ?><span class="sub"><?= (int)$r['stock'] ?> in stock</span><?php endif; ?>
        </button>
      <?php endforeach; ?>
      <p class="none" id="none" hidden>No products found.</p>
    </div>
  </section>

  <aside class="side" aria-label="Product details" id="details">
    <form method="post" action="save_product.php" class="panel" id="productForm">
      <?= csrf_field() ?><input type="hidden" name="id" id="fId" value="0">
      <div class="panel-title"><h2 id="formTitle">New product</h2>
        <button type="button" class="link" id="newBtn" hidden>+ New</button></div>

      <label class="field">Name <input type="text" name="product_name" id="fName" maxlength="80" required></label>
      <div class="two">
        <label class="field">Selling price <input type="number" name="selling_price" id="fPrice" min="0" step="0.01" required></label>
        <label class="field">Cost price <input type="number" name="cost_price" id="fCost" min="0" step="0.01" required></label>
      </div>
      <p class="margin-note" id="marginNote">&nbsp;</p>
      <label class="field">Category
        <select name="category_id" id="fCat" required><option value="">Choose…</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>"><?= h($c['category_name']) ?></option><?php endforeach; ?>
        </select></label>
      <div class="two">
        <label class="field">Code <input type="text" name="product_code" id="fCode" maxlength="10" required></label>
        <label class="field">Unit <input type="text" name="unit" id="fUnit" maxlength="15" required></label>
      </div>
      <label class="field">Supplier
        <select name="supplier_id" id="fSup" required><option value="">Choose…</option>
          <?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['supplier_id'] ?>"><?= h($s['supplier_name']) ?></option><?php endforeach; ?>
        </select></label>
      <div class="stock-box">
        <div class="stock-now"><span>In stock </span><b id="stockNow">0</b></div>
        <div class="two">
          <label class="field"><span id="addLabel">Add stock</span> <input type="number" name="add_stock" id="fAdd" min="0" step="1" placeholder="0"></label>
          <label class="field">Reorder at <input type="number" name="reorder_level" id="fReorder" min="0" step="1" required></label>
        </div>
        <label class="field">Note (optional) <input type="text" name="stock_note" id="fNote" maxlength="100" placeholder="e.g. delivery from supplier"></label>
      </div>
      <label class="check"><input type="checkbox" name="is_active" id="fActive" value="1"> Show on New Sale</label>

      <button class="btn block" id="saveBtn">Add product</button>
    </form>
  </aside>
</div>

<script>
(function () {
  const DATA = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const $ = s => document.querySelector(s);

  function load(id, fromClick) {
    const p = DATA[id];
    $('#fId').value = p ? id : 0;
    $('#fName').value = p ? p.name : '';
    $('#fPrice').value = p ? p.price : '';
    $('#fCost').value = p ? p.cost : '';
    $('#fCat').value = p ? p.category : '';
    $('#fCode').value = p ? p.code : '';
    $('#fUnit').value = p ? p.unit : 'piraso';
    $('#fSup').value = p ? p.supplier : '';
    $('#fReorder').value = p ? p.reorder : 10;
    $('#fActive').checked = p ? !!p.active : true;
    $('#fAdd').value = ''; $('#fNote').value = '';
    $('#addLabel').textContent = p ? 'Add stock' : 'Starting stock';
    stockPreview();
    $('#formTitle').textContent = p ? 'Edit product' : 'New product';
    $('#saveBtn').textContent = p ? 'Save changes' : 'Add product';
    $('#newBtn').hidden = !p;
    document.querySelectorAll('.item').forEach(c => c.classList.toggle('selected', p && +c.dataset.id === +id));
    history.replaceState(null, '', p ? '?id=' + id : location.pathname);
    margin();
    if (fromClick && window.innerWidth <= 920) $('#details').scrollIntoView({behavior: 'smooth'});
  }
  function margin() {
    const cost = parseFloat($('#fCost').value), price = parseFloat($('#fPrice').value);
    const note = $('#marginNote');
    if (!(price > 0) || isNaN(cost)) { note.innerHTML = '&nbsp;'; return; }
    const m = (price - cost) / price * 100;
    note.innerHTML = 'Margin <b class="' + (m < 0 ? 'bad' : '') + '">' + m.toFixed(1) + '%</b> (₱' + (price - cost).toFixed(2) + ' per ' + ($('#fUnit').value || 'unit') + ')';
  }
  ['#fCost', '#fPrice', '#fUnit'].forEach(s => $(s).addEventListener('input', margin));
  function stockPreview() {
    const p = DATA[$('#fId').value], now = p ? p.stock : 0, add = parseInt($('#fAdd').value) || 0;
    const unit = $('#fUnit').value || '';
    $('#stockNow').textContent = add > 0 ? `${now} + ${add} = ${now + add} ${unit}` : `${now} ${unit}`;
    const reorder = parseInt($('#fReorder').value);
    $('#stockNow').className = (now + add) <= 0 ? 'bad' : (!isNaN(reorder) && (now + add) <= reorder ? 'warn' : '');
  }
  ['#fAdd', '#fReorder', '#fUnit'].forEach(s => $(s).addEventListener('input', stockPreview));
  document.querySelectorAll('.item').forEach(c => c.addEventListener('click', () => load(+c.dataset.id, true)));
  $('#newBtn').addEventListener('click', () => { load(0, true); $('#fName').focus(); });

  // Keep the scroll position after saving (the page reloads once)
  $('#productForm').addEventListener('submit', () => { try { sessionStorage.setItem('prodScroll', scrollY); } catch (e) {} });
  try { const y = sessionStorage.getItem('prodScroll'); if (y !== null) { scrollTo(0, +y); sessionStorage.removeItem('prodScroll'); } } catch (e) {}

  // Category chips + search
  let cat = 'all';
  function filter() {
    const q = $('#search').value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.item').forEach(c => {
      const ok = (cat === 'all' || (cat === 'low' ? c.dataset.low === '1' : c.dataset.cat === cat)) && (!q || c.dataset.search.includes(q));
      c.hidden = !ok; if (ok) shown++;
    });
    $('#none').hidden = shown > 0;
  }
  document.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.chip').forEach(x => x.classList.remove('on'));
    b.classList.add('on'); cat = b.dataset.cat; filter();
  }));
  $('#search').addEventListener('input', filter);

  load(<?= $selected ?>);
})();
</script>
<?php page_bottom();