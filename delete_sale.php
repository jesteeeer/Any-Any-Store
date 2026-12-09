<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
check_csrf();
$id = (int)($_POST['id'] ?? 0);
$pdo->beginTransaction();
$pdo->prepare('DELETE FROM sale_items WHERE sale_id = ?')->execute([$id]);
$pdo->prepare('DELETE FROM sales WHERE sale_id = ?')->execute([$id]);
$pdo->commit();
flash("Deleted sale #$id.");
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
