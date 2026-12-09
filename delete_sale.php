<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
check_csrf();
$id = (int)($_POST['id'] ?? 0);
$pdo->beginTransaction();
$old = $pdo->prepare('SELECT product_id, quantity FROM sale_items WHERE sale_id = ?');
$old->execute([$id]);
$back = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
foreach ($old->fetchAll() as $o) $back->execute([$o['quantity'], $o['product_id']]);
$pdo->prepare('DELETE FROM sale_items WHERE sale_id = ?')->execute([$id]);
$pdo->prepare('DELETE FROM sales WHERE sale_id = ?')->execute([$id]);
$pdo->commit();
flash("Deleted sale #$id. Its items were returned to stock.");
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));