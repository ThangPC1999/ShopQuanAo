<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('orders');
$mine = isset($_GET['mine']);
$list = rows("SELECT o.*, u.name staff, (SELECT SUM(qty) FROM order_items i WHERE i.order_id = o.id) items FROM orders o LEFT JOIN users u ON u.id = o.assigned_to
    WHERE o.status IN ('new','confirmed','packing','shipping')" . ($mine ? ' AND o.assigned_to = ?' : '') . ' ORDER BY o.id LIMIT 400', $mine ? [$u['id']] : []);
$by = []; foreach ($list as $o) $by[$o['status']][] = $o;
$ago = function (string $t): string { $m = max(0, intdiv(time() - strtotime($t), 60)); return $m < 60 ? "$m phút" : ($m < 1440 ? intdiv($m, 60) . ' giờ' : intdiv($m, 1440) . ' ngày'); };
admin_head('Quy trình đơn'); ?>
<nav class="seg"><a href="workflow.php" <?= !$mine ? 'aria-current="true"' : '' ?>>Tất cả đơn</a><a href="?mine=1" <?= $mine ? 'aria-current="true"' : '' ?>>Đơn của tôi</a></nav>
<div class="board"><?php foreach (['new', 'confirmed', 'packing', 'shipping'] as $s): ?><section><h2><?= STATUSES[$s] ?> <span><?= count($by[$s] ?? []) ?></span></h2>
<?php foreach ($by[$s] ?? [] as $o): ?><article><div class="ph"><a href="order.php?id=<?= $o['id'] ?>"><b><?= e($o['code']) ?></b></a><small><?= $ago($o['created_at']) ?></small></div>
<p><?= e($o['customer_name']) ?>, <?= e($o['phone']) ?><br><?= $o['items'] ?> sản phẩm, <?= money($o['total']) ?><br><?= $o['paid'] ? 'Đã thanh toán' : ($o['payment_method'] === 'bank' ? '<b class="warn">Chờ chuyển khoản</b>' : 'Thu tiền khi giao') ?><br><span class="muted"><?= $o['staff'] ? 'Phụ trách: ' . e($o['staff']) : 'Chưa có người phụ trách' ?></span></p>
<?php foreach (next_steps($s, $u['role']) as $to => [$label]) if (!in_array($to, ['cancelled', 'returned'], true)): ?><?php if ($to === 'shipping'): ?><a class="btn small" href="order.php?id=<?= $o['id'] ?>#next"><?= $label ?></a><?php else: ?><form method="post" action="order.php?id=<?= $o['id'] ?>"><?= csrf_field() ?><input type="hidden" name="do" value="advance"><input type="hidden" name="from" value="<?= $s ?>"><input type="hidden" name="back" value="workflow"><button class="btn small" name="to" value="<?= $to ?>"><?= $label ?></button></form><?php endif ?><?php endif ?></article><?php endforeach ?>
<?php if (empty($by[$s])): ?><p class="muted">Không có đơn.</p><?php endif ?></section><?php endforeach ?></div>
<?php admin_foot();
