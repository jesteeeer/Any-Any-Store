<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
check_csrf();

$id      = (int)($_POST['id'] ?? 0);
$dtRaw   = $_POST['sale_datetime'] ?? '';
$ctype   = $_POST['customer_type'] ?? '';
$pay     = $_POST['payment_method'] ?? '';

$errors = [];
$dtObj = DateTime::createFromFormat('Y-m-d\TH:i', $dtRaw);
if (!$dtObj) $errors[] = 'Enter a valid date and time.';
if (!in_array($pay, ['Cash', 'GCash'], true)) $errors[] = 'Choose a payment method (Cash or GCash).';
if (!in_array($ctype, ['Walk-in', 'Suki', 'Reseller'], true)) $errors[] = 'Choose a customer type.';

$names = $pdo->query('SELECT product_id, product_name FROM products')->fetchAll(PDO::FETCH_KEY_PAIR);
$lines = [];
foreach ($_POST['product_id'] ?? [] as $k => $pid) {
    $pid = (int)$pid;
    $qty = (int)($_POST['quantity'][$k] ?? 0);
    $price = (float)($_POST['unit_price'][$k] ?? -1);
    $disc = (float)($_POST['discount'][$k] ?? 0);
    if (!isset($names[$pid])) { $errors[] = 'Every item needs a valid product.'; break; }
    if ($qty < 1) { $errors[] = 'Quantity must be at least 1.'; break; }
    if ($price < 0 || $disc < 0) { $errors[] = 'Price and discount cannot be negative.'; break; }
    if ($disc > $qty * $price) { $errors[] = 'Discount cannot be more than the item amount.'; break; }
    $lines[] = [$pid, $qty, round($price, 2), round($disc, 2)];
}
if (!$lines) $errors[] = 'Add at least one item.';
if ($errors) fail(array_unique($errors));

$pdo->beginTransaction();
try {
    $when = $dtObj->format('Y-m-d H:i:00');
    if ($id) {
        $old = $pdo->prepare('SELECT product_id, quantity FROM sale_items WHERE sale_id = ?');
        $old->execute([$id]);
        $back = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE product_id = ?');
        foreach ($old->fetchAll() as $o) $back->execute([$o['quantity'], $o['product_id']]);

        $pdo->prepare('UPDATE sales SET sale_datetime=?, customer_type=?, payment_method=? WHERE sale_id=?')
            ->execute([$when, $ctype, $pay, $id]);
        $pdo->prepare('DELETE FROM sale_items WHERE sale_id = ?')->execute([$id]);
    } else {
        $pdo->prepare('INSERT INTO sales (sale_datetime, customer_type, payment_method) VALUES (?,?,?)')
            ->execute([$when, $ctype, $pay]);
        $id = (int)$pdo->lastInsertId();
    }

    $take = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?');
    $left = $pdo->prepare('SELECT stock FROM products WHERE product_id = ?');
    $ins  = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, discount) VALUES (?,?,?,?,?)');
    $short = [];
    foreach ($lines as $l) {
        $take->execute([$l[1], $l[0], $l[1]]);
        if ($take->rowCount() === 0) {
            $left->execute([$l[0]]);
            $short[] = $names[$l[0]] . ' (only ' . (int)$left->fetchColumn() . ' left)';
            continue;
        }
        $ins->execute([$id, $l[0], $l[1], $l[2], $l[3]]);
    }
    if ($short) throw new RuntimeException('Not enough stock for: ' . implode(', ', $short) . '.');
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fail('Could not save the sale. ' . $e->getMessage());
}
flash("Saved sale #$id.");
header('Location: index.php?from=' . $dtObj->format('Y-m-d') . '&to=' . $dtObj->format('Y-m-d'));