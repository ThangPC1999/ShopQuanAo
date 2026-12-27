<?php
declare(strict_types=1);
function admin_head(string $title): void {
    $u = user(); $here = basename($_SERVER['SCRIPT_NAME']);
    $menu = [['index.php', 'Tổng quan', 'admin'], ['workflow.php', 'Quy trình đơn', 'orders'], ['orders.php', 'Đơn hàng', 'orders'], ['products.php', 'Sản phẩm', 'products'],
        ['stock.php', 'Tồn kho', 'orders'], ['staff.php', 'Nhân viên', 'admin'], ['settings.php', 'Cài đặt', 'admin']];
    $active = ['order.php' => 'orders.php', 'product.php' => 'products.php', 'movements.php' => 'stock.php'][$here] ?? $here; ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> | Quản trị</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>"><link rel="icon" href="<?= e(url('assets/placeholder.svg')) ?>"></head>
<body><header class="bar"><a class="brand" href="<?= e(url()) ?>" title="Xem trang bán hàng"><?= e(setting('shop_name')) ?></a>
<nav><?php foreach ($menu as [$file, $label, $perm]) if (can($perm)): ?><a href="<?= e(url("admin/$file")) ?>" <?= $active === $file ? 'aria-current="page"' : '' ?>><?= $label ?></a><?php endif ?></nav>
<div class="me"><a href="<?= e(url('admin/account.php')) ?>"><?= e($u['name']) ?></a><form method="post" action="<?= e(url('admin/logout.php')) ?>"><?= csrf_field() ?><button class="link">Đăng xuất</button></form></div></header>
<main><?= flashes() ?><h1><?= e($title) ?></h1>
<?php }
function admin_foot(): void { echo '</main></body></html>'; }
function pager(int $total, int $per, int $page): void {
    if ($total <= $per) return;
    $n = (int)ceil($total / $per);
    $u = fn(int $i) => '?' . http_build_query(['page' => $i] + $_GET);
    echo '<nav class="pager">' . ($page > 1 ? '<a href="' . e($u($page - 1)) . '">Trang trước</a>' : '') . "<span>Trang $page / $n</span>" . ($page < $n ? '<a href="' . e($u($page + 1)) . '">Trang sau</a>' : '') . '</nav>';
}
