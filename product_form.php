<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$p = ['product_code' => '', 'product_name' => '', 'category_id' => '', 'supplier_id' => '', 'unit' => 'piece',
      'cost_price' => '', 'selling_price' => '', 'reorder_level' => 10, 'is_active' => 1];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM products WHERE product_id = ?'); $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) { flash('Product not found.'); header('Location: products.php'); exit; }
}
$cats = $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$sups = $pdo->query('SELECT * FROM suppliers ORDER BY supplier_name')->fetchAll();
page_top($id ? 'Edit Product' : 'New Product', 'products.php');
?>
<h1><?= $id ? 'Edit product' : 'New product' ?></h1>
<form method="post" action="save_product.php">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <fieldset class="grid">
    <legend>Product details</legend>
    <label>Code <input type="text" name="product_code" maxlength="10" value="<?= h($p['product_code']) ?>" required></label>
    <label class="wide">Name <input type="text" name="product_name" maxlength="80" value="<?= h($p['product_name']) ?>" required></label>
    <label>Category
      <select name="category_id" required><option value="">Select&hellip;</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= $p['category_id'] == $c['category_id'] ? 'selected' : '' ?>><?= h($c['category_name']) ?></option><?php endforeach; ?>
      </select></label>
    <label>Supplier
      <select name="supplier_id" required><option value="">Select&hellip;</option>
        <?php foreach ($sups as $s): ?><option value="<?= (int)$s['supplier_id'] ?>" <?= $p['supplier_id'] == $s['supplier_id'] ? 'selected' : '' ?>><?= h($s['supplier_name']) ?></option><?php endforeach; ?>
      </select></label>
    <label>Unit <input type="text" name="unit" maxlength="15" value="<?= h($p['unit']) ?>" required></label>
    <label>Cost price <input type="number" name="cost_price" min="0" step="0.01" value="<?= h($p['cost_price']) ?>" required></label>
    <label>Selling price <input type="number" name="selling_price" min="0" step="0.01" value="<?= h($p['selling_price']) ?>" required></label>
    <label>Reorder level <input type="number" name="reorder_level" min="0" step="1" value="<?= h($p['reorder_level']) ?>" required></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $p['is_active'] ? 'checked' : '' ?>> Active (shown on the sale form)</label>
  </fieldset>
  <div class="formbar">
    <a href="products.php" class="btn ghost">Cancel</a>
    <button class="btn"><?= $id ? 'Save changes' : 'Add product' ?></button>
  </div>
</form>
<?php page_bottom();
