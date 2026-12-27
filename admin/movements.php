<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
require_perm('orders');
$v = int_in($_GET, 'v'); $page = max(1, int_in($_GET, 'page', 1)); $per = 50; $w = $v ? 'm.variant_id = ?' : '1=1'; $a = $v ? [$v] : [];
$total = (int)val("SELECT COUNT(*) FROM stock_movements m WHERE $w", $a);
$list = rows("SELECT m.*, v.sku, v.size, v.color, p.name, u.name staff, o.code FROM stock_movements m JOIN variants v ON v.id = m.variant_id JOIN products p ON p.id = v.product_id LEFT JOIN users u ON u.id = m.user_id LEFT JOIN orders o ON o.id = m.order_id WHERE $w ORDER BY m.id DESC LIMIT $per OFFSET " . ($page - 1) * $per, $a);
admin_head('Lịch sử nhập xuất'); ?>
<p><a href="stock.php">Về trang tồn kho</a><?php if ($v): ?>, <a href="movements.php">xem tất cả mặt hàng</a><?php endif ?></p>
<div class="scroll"><table><tr><th>Thời gian</th><th>Mặt hàng</th><th>Lý do</th><th class="n">Thay đổi</th><th class="n">Còn lại</th><th>Người thực hiện</th></tr>
<?php foreach ($list as $m): ?><tr><td><?= dt($m['created_at']) ?></td><td><?= e($m['name']) ?><br><small><?= e($m['sku']) ?>, <?= e($m['color']) ?>, size <?= e($m['size']) ?></small></td><td><?= REASONS[$m['reason']] ?><?php if ($m['code']): ?> <a href="order.php?id=<?= $m['order_id'] ?>"><?= e($m['code']) ?></a><?php endif ?><?php if ($m['note'] !== ''): ?><br><small><?= e($m['note']) ?></small><?php endif ?></td><td class="n"><b><?= ($m['delta'] > 0 ? '+' : '−') . abs($m['delta']) ?></b></td><td class="n"><?= $m['balance'] ?></td><td><?= e($m['staff'] ?? 'Khách đặt hàng') ?></td></tr><?php endforeach ?></table></div>
<?php pager($total, $per, $page); admin_foot();
