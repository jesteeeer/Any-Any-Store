<?php
require 'config.php';
$rows = $pdo->query('SELECT p.*, c.category_name, s.supplier_name
                     FROM products p
                     JOIN categories c ON c.category_id = p.category_id
                     JOIN suppliers s ON s.supplier_id = p.supplier_id
                     ORDER BY c.category_name, p.product_name')->fetchAll();
page_top('Products', 'products.php');
?>
<h1>Products</h1>
<div class="filter"><span></span><a class="btn" href="product_form.php">+ New product</a></div>
<div class="tablewrap"><table>
  <thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Supplier</th><th>Unit</th>
    <th class="num">Cost</th><th class="num">Price</th><th class="num">Margin</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): $m = $p['selling_price'] > 0 ? ($p['selling_price'] - $p['cost_price']) / $p['selling_price'] * 100 : 0; ?>
    <tr<?= $p['is_active'] ? '' : ' class="muted"' ?>>
      <td><?= h($p['product_code']) ?></td><td><?= h($p['product_name']) ?></td>
      <td><?= h($p['category_name']) ?></td><td><?= h($p['supplier_name']) ?></td><td><?= h($p['unit']) ?></td>
      <td class="num"><?= peso($p['cost_price']) ?></td><td class="num"><?= peso($p['selling_price']) ?></td>
      <td class="num"><?= number_format($m, 1) ?>%</td>
      <td><?= $p['is_active'] ? 'Active' : 'Inactive' ?></td>
      <td class="actions"><a href="product_form.php?id=<?= (int)$p['product_id'] ?>">Edit</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php page_bottom();
