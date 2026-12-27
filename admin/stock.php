<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('orders');
$s = str_in($_GET, 'q', 80); $f = str_in($_GET, 'f', 5); $page = max(1, int_in($_GET, 'page', 1)); $per = 40; $low = (int)setting('low_stock');
if (is_post()) {
    try {
        if (!can('stock')) throw new AppError('Bạn không có quyền thay đổi tồn kho.');
        $id = int_in($_POST, 'id'); $n = int_in($_POST, 'qty', -1); $type = str_in($_POST, 'type');
        if (!in_array($type, ['import', 'export', 'count'], true)) throw new AppError('Loại phiếu không hợp lệ.');
        if ($n < 0 || $n > 999999 || ($n === 0 && $type !== 'count')) throw new AppError('Số lượng chưa hợp lệ.');
        tx(function () use ($id, $n, $type, $u) {
            $cur = val('SELECT stock FROM variants WHERE id = ? FOR UPDATE', [$id]);
            if ($cur === false) throw new AppError('Không tìm thấy mặt hàng.');
            change_stock($id, ['import' => $n, 'export' => -$n, 'count' => $n - $cur][$type], $type, null, $u['id'], str_in($_POST, 'note', 300));
        });
        flash('Đã cập nhật tồn kho: ' . val('SELECT CONCAT(sku, " còn ", stock) FROM variants WHERE id = ?', [$id]) . '.');
    } catch (AppError $x) { flash($x->getMessage(), 'err'); }
    redirect('admin/stock.php?' . http_build_query(array_filter(['q' => $s, 'f' => $f, 'page' => $page])));
}
$w = 'v.active = 1'; $a = [];
if ($s !== '') { $w .= ' AND (p.name LIKE ? OR v.sku LIKE ? OR v.color LIKE ?)'; array_push($a, like($s), like($s), like($s)); }
if ($f === 'low') { $w .= ' AND v.stock <= ?'; $a[] = $low; } elseif ($f === 'out') $w .= ' AND v.stock = 0'; else $f = '';
$sum = row("SELECT COUNT(*) n, COALESCE(SUM(v.stock),0) units, COALESCE(SUM(v.stock * COALESCE(p.sale_price, p.price)),0) worth FROM variants v JOIN products p ON p.id = v.product_id WHERE $w", $a);
$list = rows("SELECT v.*, p.name FROM variants v JOIN products p ON p.id = v.product_id WHERE $w ORDER BY p.id DESC, v.id LIMIT $per OFFSET " . ($page - 1) * $per, $a);
$tab = fn(string $k) => '?' . http_build_query(array_filter(['f' => $k, 'q' => $s]));
admin_head('Tồn kho'); ?>
<nav class="seg"><?php foreach (['' => 'Tất cả', 'low' => "Sắp hết (≤ $low)", 'out' => 'Hết hàng'] as $k => $l): ?><a href="<?= e($tab($k)) ?>" <?= $f === $k ? 'aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?><a href="movements.php">Lịch sử nhập xuất</a></nav>
<form class="filters"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="search" name="q" value="<?= e($s) ?>" placeholder="Tên, SKU hoặc màu" aria-label="Tìm mặt hàng"><button class="btn ghost">Tìm</button></form>
<p><?= $sum['n'] ?> mặt hàng, <?= number_format((int)$sum['units'], 0, ',', '.') ?> sản phẩm<?php if (can('admin')): ?>, giá trị theo giá bán <?= money($sum['worth']) ?><?php endif ?></p>
<div class="scroll"><table class="stockt"><tr><th>Sản phẩm</th><th>SKU</th><th class="n">Tồn</th><?php if (can('stock')): ?><th>Cập nhật</th><?php endif ?><th></th></tr>
<?php foreach ($list as $v): ?><tr><td><?= e($v['name']) ?><br><small><?= e($v['color']) ?>, size <?= e($v['size']) ?></small></td><td><?= e($v['sku']) ?></td><td class="n"><b><?= $v['stock'] ?></b><?php if ($v['stock'] <= $low): ?><br><small class="warn"><?= $v['stock'] ? 'Sắp hết' : 'Hết hàng' ?></small><?php endif ?></td>
<?php if (can('stock')): ?><td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><select name="type" aria-label="Loại"><option value="import">Nhập thêm</option><option value="export">Xuất bớt</option><option value="count">Đếm lại còn</option></select><input type="number" name="qty" min="0" max="999999" required aria-label="Số lượng"><input name="note" placeholder="Ghi chú" maxlength="300" aria-label="Ghi chú"><button class="btn ghost">Lưu</button></form></td><?php endif ?>
<td><a href="movements.php?v=<?= $v['id'] ?>">Lịch sử</a></td></tr><?php endforeach ?></table></div>
<?php if (!$list): ?><p class="muted">Không có mặt hàng nào phù hợp.</p><?php endif; pager((int)$sum['n'], $per, $page); admin_foot();
