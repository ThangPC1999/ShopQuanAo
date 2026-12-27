<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout_shop.php';
$lines = cart_lines();
if (!$lines) redirect(isset($_SESSION['last_order']) && is_post() ? 'order.php?code=' . $_SESSION['last_order'] : 'cart.php');
foreach ($lines as $l) if ($l['qty'] > $l['stock']) { flash('Một số sản phẩm không còn đủ số lượng. Hãy kiểm tra lại giỏ hàng.', 'err'); redirect('cart.php'); }
$sub = subtotal($lines); $ship = shipping_for($sub); $total = $sub + $ship; $errors = [];
$bank = setting('bank_info') !== '';
$c = ['name' => str_in($_POST, 'name', 100), 'phone' => preg_replace('/[\s.\-()]/', '', str_in($_POST, 'phone', 30)), 'address' => str_in($_POST, 'address', 300),
    'note' => str_in($_POST, 'note', 500), 'payment' => $bank && str_in($_POST, 'payment') === 'bank' ? 'bank' : 'cod'];
if (is_post()) {
    check_csrf();
    if ($c['name'] === '') $errors[] = 'Hãy nhập họ tên người nhận.';
    if (!preg_match('/^(0\d{9,10}|\+\d{9,15})$/', $c['phone'])) $errors[] = 'Số điện thoại chưa đúng. Ví dụ: 0901234567.';
    if (mb_strlen($c['address']) < 10) $errors[] = 'Hãy nhập địa chỉ đầy đủ: số nhà, đường, phường/xã, tỉnh/thành.';
    if (int_in($_POST, 'total') !== $total) $errors[] = 'Giá vừa được cập nhật. Hãy xem lại tổng tiền rồi đặt hàng.';
    if (!$errors && str_in($_POST, 'website') !== '') $errors[] = 'Không gửi được đơn hàng.'; // bẫy bot
    if (!$errors && ((int)val('SELECT COUNT(*) FROM orders WHERE phone = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$c['phone']]) >= 5
        || (int)val('SELECT COUNT(*) FROM orders WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$_SERVER['REMOTE_ADDR'] ?? '']) >= 30)) $errors[] = 'Bạn đã đặt nhiều đơn trong thời gian ngắn. Vui lòng thử lại sau hoặc gọi hotline.';
    if (!$errors) {
        try {
            $code = create_order($c, $lines);
            $_SESSION['cart'] = []; $_SESSION['last_order'] = $code; $_SESSION['my_orders'][] = $code;
            flash('Đặt hàng thành công. Chúng tôi sẽ gọi để xác nhận đơn.');
            redirect('order.php?code=' . $code);
        } catch (AppError $x) { $errors[] = $x->getMessage(); }
    }
}
shop_head('Đặt hàng'); ?>
<h1>Đặt hàng</h1>
<?php foreach ($errors as $x): ?><p class="flash err" role="alert"><?= e($x) ?></p><?php endforeach ?>
<form method="post" class="checkout"><?= csrf_field() ?><input type="hidden" name="total" value="<?= $total ?>">
  <div>
    <label>Họ tên người nhận <input name="name" value="<?= e($c['name']) ?>" required maxlength="100" autocomplete="name"></label>
    <label>Số điện thoại <input name="phone" type="tel" value="<?= e($c['phone']) ?>" required maxlength="30" autocomplete="tel"></label>
    <label>Địa chỉ nhận hàng <textarea name="address" rows="3" required maxlength="300" autocomplete="street-address"><?= e($c['address']) ?></textarea></label>
    <label>Ghi chú (không bắt buộc) <input name="note" value="<?= e($c['note']) ?>" maxlength="500"></label>
    <label class="hide" aria-hidden="true">Website <input name="website" tabindex="-1" autocomplete="off"></label>
    <fieldset><legend>Thanh toán</legend>
      <label class="radio"><input type="radio" name="payment" value="cod" <?= $c['payment'] === 'cod' ? 'checked' : '' ?>> Thanh toán khi nhận hàng</label>
      <?php if ($bank): ?><label class="radio"><input type="radio" name="payment" value="bank" <?= $c['payment'] === 'bank' ? 'checked' : '' ?>> Chuyển khoản ngân hàng</label><?php endif ?>
    </fieldset>
  </div>
  <div class="sum"><?php foreach ($lines as $l): ?><p><span><?= e($l['name']) ?> (<?= e($l['color']) ?>, <?= e($l['size']) ?>) × <?= $l['qty'] ?></span><span><?= money($l['unit'] * $l['qty']) ?></span></p><?php endforeach ?>
    <p><span>Phí giao hàng</span><span><?= $ship ? money($ship) : 'Miễn phí' ?></span></p><p class="total"><span>Tổng cộng</span><b><?= money($total) ?></b></p>
    <button class="btn">Xác nhận đặt hàng</button></div>
</form>
<?php shop_foot();
