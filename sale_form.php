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
    $st = $pdo->prepare('SELECT product_id, quantity, unit_price, discount FROM sale_items WHERE sale_id = ? ORDER BY sale_item_id');
    $st->execute([$id]); $lines = $st->fetchAll();
}
if (!$lines) $lines = [['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'discount' => 0]];

$products = $pdo->query('SELECT p.product_id, p.product_code, p.product_name, p.selling_price, c.category_name
                         FROM products p JOIN categories c ON c.category_id = p.category_id
                         WHERE p.is_active = 1 ORDER BY c.category_name, p.product_name')->fetchAll();

function product_options($products, $selected) {
    $out = '<option value="">Select product&hellip;</option>'; $cat = null;
    foreach ($products as $p) {
        if ($p['category_name'] !== $cat) { if ($cat !== null) $out .= '</optgroup>'; $cat = $p['category_name']; $out .= '<optgroup label="' . h($cat) . '">'; }
        $out .= '<option value="' . (int)$p['product_id'] . '" data-price="' . h($p['selling_price']) . '"'
              . ((string)$selected === (string)$p['product_id'] ? ' selected' : '') . '>'
              . h($p['product_code'] . ' - ' . $p['product_name']) . '</option>';
    }
    return $out . '</optgroup>';
}
page_top($id ? 'Edit Sale' : 'New Sale', 'sale_form.php');
?>
<h1><?= $id ? 'Edit sale #' . $id : 'New sale' ?></h1>
<form method="post" action="save_sale.php" id="saleForm">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <fieldset class="grid">
    <legend>Sale details</legend>
    <label>Date and time <input type="datetime-local" name="sale_datetime" id="saleWhen" value="<?= h($sale['sale_datetime']) ?>" required<?= $id ? '' : ' data-default-now="1"' ?>></label>
    <label>Customer type
      <select name="customer_type">
        <?php foreach (['Walk-in', 'Suki', 'Reseller'] as $c): ?>
          <option <?= $sale['customer_type'] === $c ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Payment method
      <select name="payment_method">
        <?php foreach (['Cash', 'GCash', 'Utang'] as $p): ?>
          <option <?= $sale['payment_method'] === $p ? 'selected' : '' ?>><?= $p ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </fieldset>

  <fieldset>
    <legend>Items</legend>
    <div class="tablewrap"><table id="lines">
      <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Discount</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lines as $l): ?>
        <tr>
          <td><select name="product_id[]" class="prod" required><?= product_options($products, $l['product_id']) ?></select></td>
          <td class="num"><input type="number" name="quantity[]" class="qty" min="1" step="1" value="<?= h($l['quantity']) ?>" required></td>
          <td class="num"><input type="number" name="unit_price[]" class="price" min="0" step="0.01" value="<?= h($l['unit_price']) ?>" required></td>
          <td class="num"><input type="number" name="discount[]" class="disc" min="0" step="0.01" value="<?= h($l['discount']) ?>"></td>
          <td class="num amount">0.00</td>
          <td><button type="button" class="link danger remove" aria-label="Remove item">Remove</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="formbar spread">
      <button type="button" class="btn ghost" id="addLine">+ Add item</button>
      <div class="grand">Total: <b id="grand">&#8369;0.00</b></div>
    </div>
  </fieldset>
  <div class="formbar">
    <a href="index.php" class="btn ghost">Cancel</a>
    <button class="btn"><?= $id ? 'Save changes' : 'Save sale' ?></button>
  </div>
</form>
<script>
(function () {
  // New sale: default the date and time to this computer's current date and time (still editable)
  const when = document.getElementById('saleWhen');
  if (when.dataset.defaultNow) {
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    when.value = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) +
                 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
  }
  const tbody = document.querySelector('#lines tbody');
  const fmt = n => n.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  function recalc() {
    let total = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
      const q = parseFloat(tr.querySelector('.qty').value) || 0;
      const p = parseFloat(tr.querySelector('.price').value) || 0;
      const d = parseFloat(tr.querySelector('.disc').value) || 0;
      const a = Math.max(0, q * p - d);
      tr.querySelector('.amount').textContent = fmt(a);
      total += a;
    });
    document.getElementById('grand').textContent = '₱' + fmt(total);
  }
  tbody.addEventListener('change', e => {
    if (e.target.classList.contains('prod')) {
      const opt = e.target.selectedOptions[0];
      if (opt && opt.dataset.price) e.target.closest('tr').querySelector('.price').value = opt.dataset.price;
    }
    recalc();
  });
  tbody.addEventListener('input', recalc);
  tbody.addEventListener('click', e => {
    if (e.target.classList.contains('remove') && tbody.rows.length > 1) { e.target.closest('tr').remove(); recalc(); }
  });
  document.getElementById('addLine').addEventListener('click', () => {
    const tr = tbody.rows[0].cloneNode(true);
    tr.querySelector('.prod').value = '';
    tr.querySelector('.qty').value = 1;
    tr.querySelector('.price').value = '';
    tr.querySelector('.disc').value = 0;
    tbody.appendChild(tr); recalc();
  });
  recalc();
})();
</script>
<?php page_bottom();