<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout_shop.php';
$code = strtoupper(str_in(is_post() ? $_POST : $_GET, 'code', 20)); $o = null;
if (is_post()) {
    check_csrf();
    $o = row('SELECT * FROM orders WHERE code = ? AND phone = ?', [$code, preg_replace('/[\s.\-()]/', '', str_in($_POST, 'phone', 30))]);
    if ($o) { $_SESSION['my_orders'][] = $o['code']; redirect('order.php?code=' . $o['code']); }
    flash('Không tìm thấy đơn. Hãy kiểm tra lại mã đơn và số điện thoại đặt hàng.', 'err');
} elseif ($code !== '' && in_array($code, $_SESSION['my_orders'] ?? [], true)) {
    $o = row('SELECT * FROM orders WHERE code = ?', [$code]);
}
shop_head('Tra cứu đơn hàng');
if (!$o): ?>
<h1>Tra cứu đơn hàng</h1>
<form method="post" class="narrow"><?= csrf_field() ?>
  <label>Mã đơn hàng <input name="code" value="<?= e($code) ?>" required placeholder="DH…"></label>
  <label>Số điện thoại đặt hàng <input name="phone" type="tel" required></label><button class="btn">Xem đơn</button></form>
<?php else: $items = rows('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]); $logs = rows('SELECT to_status, created_at FROM order_logs WHERE order_id = ? AND to_status IS NOT NULL ORDER BY id', [$o['id']]); ?>
<h1>Đơn <?= e($o['code']) ?></h1>
<p>Trạng thái: <b><?= e(STATUSES[$o['status']]) ?></b><?php if ($o['tracking_code']): ?>, mã vận đơn <b><?= e($o['tracking_code']) ?></b><?php endif ?></p>
<?php if ($o['payment_method'] === 'bank' && !$o['paid'] && !in_array($o['status'], ['cancelled', 'returned'], true)): ?>
<div class="bank"><b>Thông tin chuyển khoản</b><br><?= nl2br(e(setting('bank_info'))) ?><br>Số tiền: <b><?= money($o['total']) ?></b><br>Nội dung: <b><?= e($o['code']) ?></b></div><?php endif ?>
<div class="checkout"><div><h2>Tiến trình</h2><ol class="steps"><?php foreach ($logs as $l): ?><li><b><?= e(STATUSES[$l['to_status']]) ?></b> <span class="muted"><?= dt($l['created_at']) ?></span></li><?php endforeach ?></ol>
<h2>Người nhận</h2><p><?= e($o['customer_name']) ?>, <?= e($o['phone']) ?><br><?= e($o['address']) ?></p></div>
<div class="sum"><?php foreach ($items as $i): ?><p><span><?= e($i['product_name']) ?> (<?= e($i['color']) ?>, <?= e($i['size']) ?>) × <?= $i['qty'] ?></span><span><?= money($i['price'] * $i['qty']) ?></span></p><?php endforeach ?>
<p><span>Phí giao hàng</span><span><?= $o['shipping_fee'] ? money($o['shipping_fee']) : 'Miễn phí' ?></span></p><p class="total"><span>Tổng cộng</span><b><?= money($o['total']) ?></b></p></div></div>
<?php endif; shop_foot();
