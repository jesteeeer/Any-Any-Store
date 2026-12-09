<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: products.php'); exit; }
check_csrf();
$id   = (int)($_POST['id'] ?? 0);
$code = strtoupper(trim($_POST['product_code'] ?? ''));
$name = trim($_POST['product_name'] ?? '');
$cat  = (int)($_POST['category_id'] ?? 0);
$sup  = (int)($_POST['supplier_id'] ?? 0);
$unit = trim($_POST['unit'] ?? '');
$cost = (float)($_POST['cost_price'] ?? -1);
$price = (float)($_POST['selling_price'] ?? -1);
$reorder = (int)($_POST['reorder_level'] ?? 0);
$active = isset($_POST['is_active']) ? 1 : 0;
$addStock = (int)($_POST['add_stock'] ?? 0);
$stockNote = trim($_POST['stock_note'] ?? '');

$errors = [];
if ($code === '' || $name === '' || $unit === '') $errors[] = 'Code, name, and unit are required.';
if ($cost < 0 || $price < 0) $errors[] = 'Prices cannot be negative.';
if ($price < $cost) $errors[] = 'Selling price is lower than the cost price.';
if ($addStock < 0) $errors[] = 'Stock to add cannot be negative.';
if ($reorder < 0) $errors[] = 'Reorder level cannot be negative.';
$chk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_id = ?'); $chk->execute([$cat]);
if (!$chk->fetchColumn()) $errors[] = 'Choose a category.';
$chk = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE supplier_id = ?'); $chk->execute([$sup]);
if (!$chk->fetchColumn()) $errors[] = 'Choose a supplier.';
$chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE product_code = ? AND product_id <> ?'); $chk->execute([$code, $id]);
if ($chk->fetchColumn()) $errors[] = 'That product code is already used.';
if ($errors) fail($errors);

$vals = [$code, $name, $cat, $sup, $unit, round($cost, 2), round($price, 2), $reorder, $active];
$pdo->beginTransaction();
if ($id) {
    $vals[] = $id;
    $pdo->prepare('UPDATE products SET product_code=?, product_name=?, category_id=?, supplier_id=?, unit=?, cost_price=?, selling_price=?, reorder_level=?, is_active=? WHERE product_id=?')->execute($vals);
} else {
    $pdo->prepare('INSERT INTO products (product_code, product_name, category_id, supplier_id, unit, cost_price, selling_price, reorder_level, is_active) VALUES (?,?,?,?,?,?,?,?,?)')->execute($vals);
    $id = (int)$pdo->lastInsertId();
}
if ($addStock > 0) {
    $pdo->prepare('INSERT INTO stock_ins (product_id, quantity, stocked_at, note) VALUES (?,?,?,?)')
        ->execute([$id, $addStock, date('Y-m-d H:i:s'), $stockNote !== '' ? mb_substr($stockNote, 0, 100) : null]);
    $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?')->execute([$addStock, $id]);
}
$pdo->commit();
flash("Saved product $code." . ($addStock > 0 ? " Added $addStock to stock." : ''));
header('Location: products.php?id=' . $id);