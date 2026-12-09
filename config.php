<?php
date_default_timezone_set('Asia/Manila');

$DB_HOST = getenv('TB_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('TB_DB_NAME') ?: 'tindahan_bi';
$DB_USER = getenv('TB_DB_USER') ?: 'root';
$DB_PASS = getenv('TB_DB_PASS') ?: '';
$dsn = getenv('TB_DSN') ?: "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Cannot connect to the database. Start MySQL in XAMPP and import tindahan_schema.sql first.');
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function peso($n) { return '&#8369;' . number_format((float)$n, 2); }
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Invalid form token. Go back and try again.');
    }
}
function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function fail($errors) {
    http_response_code(422);
    exit('<p>' . implode('<br>', array_map('h', (array)$errors)) . '</p><p><a href="javascript:history.back()">Go back</a></p>');
}
// ---- Category colors (a thin color bar on each product card) ----
const CATEGORY_COLORS = [1 => '#0284c7', 2 => '#ca8a04', 3 => '#ea580c', 4 => '#dc2626', 5 => '#78716c',
    6 => '#65a30d', 7 => '#7c3aed', 8 => '#16a34a', 9 => '#b45309', 10 => '#0891b2'];
function category_color($categoryId) { return CATEGORY_COLORS[(int)$categoryId] ?? '#64748b'; }

function page_top($title, $active) {
    $nav = ['index.php' => 'Sales', 'sale_form.php' => 'New Sale', 'products.php' => 'Products'];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . h($title) . ' | Any-Any Tindahan</title>'
       . '<link rel="preconnect" href="https://fonts.googleapis.com">'
       . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
       . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap">'
       . '<link rel="stylesheet" href="style.css?v=' . @filemtime(__DIR__ . '/style.css') . '"></head><body>'
       . '<header class="topbar"><div class="topbar-inner">'
       . '<a class="brand" href="index.php">Any-Any Tindahan</a><nav aria-label="Main">';
    foreach ($nav as $href => $label) {
        echo '<a href="' . $href . '"' . ($active === $href ? ' class="on" aria-current="page"' : '') . '>' . $label . '</a>';
    }
    echo '</nav><div class="topbar-right"><span class="today">' . date('D, M j') . '</span></div>'
       . '</div></header><main>';
    if ($m = flash()) echo '<div class="flash">' . h($m) . '</div>';
}
function page_bottom() {
    echo '</main><footer>Any-Any Tindahan Sales Monitor &middot; fictional store &middot; BI final project</footer></body></html>';
}