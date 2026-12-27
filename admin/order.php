<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('orders');
$id = int_in($_GET, 'id');
$o = row('SELECT * FROM orders WHERE id = ?', [$id]) ?? fail_page(404, 'Không tìm thấy đơn hàng.');
if (is_post()) {
    $note = str_in($_POST, 'note');
    try {
        switch (str_in($_POST, 'do')) {
            case 'advance':
                $to = str_in($_POST, 'to');
                if (in_array($to, ['cancelled', 'returned'], true) && $note === '') throw new AppError('Hãy ghi lý do huỷ hoặc hoàn hàng.');
                advance_order($id, str_in($_POST, 'from'), $to, $u, $note, str_in($_POST, 'tracking', 60));
                flash("Đơn {$o['code']}: " . STATUSES[$to] . '.');
                break;
            case 'note':
                if ($note !== '') { q('INSERT INTO order_logs (order_id, user_id, note) VALUES (?,?,?)', [$id, $u['id'], $note]); flash('Đã lưu ghi chú.'); }
                break;
            case 'paid':
                if (!can('payment')) throw new AppError('Bạn không có quyền cập nhật thanh toán.');
                $paid = int_in($_POST, 'paid') ? 1 : 0;
                tx(function () use ($id, $u, $paid) {
                    if (q('UPDATE orders SET paid = ? WHERE id = ? AND paid <> ?', [$paid, $id, $paid])->rowCount())
                        q('INSERT INTO order_logs (order_id, user_id, note) VALUES (?,?,?)', [$id, $u['id'], $paid ? 'Đánh dấu đã thanh toán' : 'Đánh dấu chưa thanh toán']);
                });
                flash('Đã cập nhật thanh toán.');
                break;
            case 'assign':
                $to = can('admin') ? int_in($_POST, 'staff') : $u['id'];
                $name = $to ? val('SELECT name FROM users WHERE id = ? AND active = 1', [$to]) : 'không ai';
                if ($name === false) throw new AppError('Nhân viên không hợp lệ.');
                q('UPDATE orders SET assigned_to = ? WHERE id = ?', [$to ?: null, $id]);
                q('INSERT INTO order_logs (order_id, user_id, note) VALUES (?,?,?)', [$id, $u['id'], "Phụ trách: $name"]);
                flash('Đã cập nhật người phụ trách.');
                break;
        }
    } catch (AppError $x) { flash($x->getMessage(), 'err'); }
    redirect(str_in($_POST, 'back') === 'workflow' ? 'admin/workflow.php' : "admin/order.php?id=$id");
}
$items = rows('SELECT i.*, v.stock FROM order_items i JOIN variants v ON v.id = i.variant_id WHERE i.order_id = ?', [$id]);
$logs = rows('SELECT l.*, u.name staff FROM order_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.order_id = ? ORDER BY l.id DESC', [$id]);
$staff = rows('SELECT id, name, role FROM users WHERE active = 1 ORDER BY name');
$steps = next_steps($o['status'], $u['role']);
admin_head('Đơn ' . $o['code']); ?>
<p><?= badge($o['status']) ?> Đặt lúc <?= dt($o['created_at']) ?></p>
<div class="two wide"><div>
<section class="panel"><h2>Sản phẩm cần lấy</h2><div class="scroll"><table><tr><th>Sản phẩm</th><th>SKU</th><th class="n">SL</th><th class="n">Đơn giá</th><th class="n">Thành tiền</th></tr>
<?php foreach ($items as $i): ?><tr><td><?= e($i['product_name']) ?><br><small><?= e($i['color']) ?>, size <?= e($i['size']) ?></small></td><td><?= e($i['sku']) ?></td><td class="n"><b><?= $i['qty'] ?></b></td><td class="n"><?= money($i['price']) ?></td><td class="n"><?= money($i['price'] * $i['qty']) ?></td></tr><?php endforeach ?>
<tr><td colspan="4">Phí giao hàng</td><td class="n"><?= money($o['shipping_fee']) ?></td></tr><tr><td colspan="4"><b>Tổng cộng</b></td><td class="n"><b><?= money($o['total']) ?></b></td></tr></table></div></section>
<section class="panel"><h2>Lịch sử xử lý</h2><ul class="log"><?php foreach ($logs as $l): ?><li><small><?= dt($l['created_at']) ?>, <?= e($l['staff'] ?? 'Hệ thống') ?></small><br><?php if ($l['to_status']): ?><b><?= e(STATUSES[$l['to_status']]) ?></b> <?php endif ?><?= e($l['note']) ?></li><?php endforeach ?></ul>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="note"><input name="note" placeholder="Thêm ghi chú nội bộ" aria-label="Ghi chú" required maxlength="500"><button class="btn ghost">Lưu</button></form></section></div>
<div>
<?php if ($steps): ?><section class="panel" id="next"><h2>Bước tiếp theo</h2><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="do" value="advance"><input type="hidden" name="from" value="<?= e($o['status']) ?>">
<?php if (isset($steps['shipping'])): ?><label>Mã vận đơn (nếu có) <input name="tracking" maxlength="60"></label><?php endif ?>
<label>Ghi chú<?= isset($steps['cancelled']) || isset($steps['returned']) ? ' (bắt buộc khi huỷ hoặc hoàn)' : '' ?> <input name="note" maxlength="500"></label>
<div class="btns"><?php foreach ($steps as $to => [$label]): ?><button class="btn <?= in_array($to, ['cancelled', 'returned'], true) ? 'danger' : '' ?>" name="to" value="<?= $to ?>"><?= $label ?></button><?php endforeach ?></div></form>
<?php if ($o['paid'] && isset($steps['cancelled'])): ?><p class="warn">Khách đã thanh toán. Nếu huỷ đơn, hãy hoàn tiền cho khách.</p><?php endif ?></section>
<?php elseif (FLOW[$o['status']]): ?><section class="panel"><h2>Bước tiếp theo</h2><p class="muted">Bước này do bộ phận khác xử lý.</p></section><?php endif ?>
<section class="panel"><h2>Người nhận</h2><p><?= e($o['customer_name']) ?><br><a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a><br><?= e($o['address']) ?></p><?php if ($o['note'] !== ''): ?><p><b>Khách ghi chú:</b> <?= e($o['note']) ?></p><?php endif ?><?php if ($o['tracking_code'] !== ''): ?><p><b>Mã vận đơn:</b> <?= e($o['tracking_code']) ?></p><?php endif ?></section>
<section class="panel"><h2>Thanh toán</h2><p><?= $o['payment_method'] === 'bank' ? 'Chuyển khoản' : 'Thu tiền khi giao (COD)' ?>: <b><?= $o['paid'] ? 'đã thanh toán' : 'chưa thanh toán' ?></b></p><?php if (can('payment')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="paid"><button class="btn ghost" name="paid" value="<?= $o['paid'] ? 0 : 1 ?>"><?= $o['paid'] ? 'Đánh dấu chưa thanh toán' : 'Đánh dấu đã thanh toán' ?></button></form><?php endif ?></section>
<section class="panel"><h2>Người phụ trách</h2><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="assign"><?php if (can('admin')): ?><select name="staff" aria-label="Nhân viên"><option value="0">Chưa có ai</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= $o['assigned_to'] === $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= ROLES[$s['role']] ?>)</option><?php endforeach ?></select><button class="btn ghost">Giao việc</button>
<?php else: ?><span><?= e(array_column($staff, 'name', 'id')[$o['assigned_to']] ?? 'Chưa có ai') ?></span><?php if ($o['assigned_to'] !== $u['id']): ?><button class="btn ghost">Tôi nhận đơn này</button><?php endif ?><?php endif ?></form></section></div></div>
<?php admin_foot();
