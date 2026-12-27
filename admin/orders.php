<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
require_perm('orders');
$st = str_in($_GET, 'status', 20); $s = str_in($_GET, 'q', 80); $date = str_in($_GET, 'date', 10); $page = max(1, int_in($_GET, 'page', 1)); $per = 30;
$w = '1=1'; $a = [];
if ($s !== '') { $w .= ' AND (o.code LIKE ? OR o.phone LIKE ? OR o.customer_name LIKE ?)'; array_push($a, like($s), like($s), like($s)); }
if (preg_match('/^\d{4}-\d\d-\d\d$/', $date) && strtotime($date)) { $w .= ' AND o.created_at >= ? AND o.created_at < ? + INTERVAL 1 DAY'; array_push($a, $date, $date); } else $date = '';
$counts = array_column(rows("SELECT status, COUNT(*) n FROM orders o WHERE $w GROUP BY status", $a), 'n', 'status');
if (isset(STATUSES[$st])) { $w .= ' AND o.status = ?'; $a[] = $st; } else $st = '';
$total = $st ? ($counts[$st] ?? 0) : array_sum($counts);
$list = rows("SELECT o.*, u.name staff FROM orders o LEFT JOIN users u ON u.id = o.assigned_to WHERE $w ORDER BY o.id DESC LIMIT $per OFFSET " . ($page - 1) * $per, $a);
$tab = fn(string $k) => '?' . http_build_query(array_filter(['status' => $k, 'q' => $s, 'date' => $date]));
admin_head('Đơn hàng'); ?>
<nav class="seg"><a href="<?= e($tab('')) ?>" <?= $st === '' ? 'aria-current="true"' : '' ?>>Tất cả (<?= array_sum($counts) ?>)</a><?php foreach (STATUSES as $k => $l): ?><a href="<?= e($tab($k)) ?>" <?= $st === $k ? 'aria-current="true"' : '' ?>><?= $l ?> (<?= $counts[$k] ?? 0 ?>)</a><?php endforeach ?></nav>
<form class="filters"><input type="hidden" name="status" value="<?= e($st) ?>"><input type="search" name="q" value="<?= e($s) ?>" placeholder="Mã đơn, tên hoặc số điện thoại" aria-label="Tìm đơn"><input type="date" name="date" value="<?= e($date) ?>" aria-label="Ngày đặt"><button class="btn">Lọc</button></form>
<div class="scroll"><table><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Khách hàng</th><th>Trạng thái</th><th>Thanh toán</th><th>Phụ trách</th><th class="n">Tổng tiền</th></tr>
<?php foreach ($list as $o): ?><tr><td><a href="order.php?id=<?= $o['id'] ?>"><b><?= e($o['code']) ?></b></a></td><td><?= dt($o['created_at']) ?></td><td><?= e($o['customer_name']) ?><br><small><?= e($o['phone']) ?></small></td><td><?= badge($o['status']) ?></td><td><?= $o['paid'] ? 'Đã thanh toán' : 'Chưa thanh toán' ?></td><td><?= e($o['staff'] ?? '') ?></td><td class="n"><?= money($o['total']) ?></td></tr><?php endforeach ?></table></div>
<?php if (!$list): ?><p class="muted">Không có đơn hàng nào phù hợp.</p><?php endif; pager($total, $per, $page); admin_foot();
