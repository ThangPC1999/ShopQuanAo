<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout_shop.php';
if (is_post()) {
    check_csrf();
    $qty = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
    if (isset($_POST['remove'])) $qty[int_in($_POST, 'remove')] = '0';
    foreach ($qty as $id => $n) {
        $id = (int)$id;
        if (!isset($_SESSION['cart'][$id]) || !is_string($n)) continue;
        $n = min(20, (int)$n);
        if ($n < 1) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id] = $n;
    }
    redirect(isset($_POST['checkout']) ? 'checkout.php' : 'cart.php');
}
$lines = cart_lines();
// Bỏ các món đã ngừng bán ra khỏi giỏ.
if (count($lines) !== count($_SESSION['cart'] ?? [])) $_SESSION['cart'] = array_column($lines, 'qty', 'id');
$sub = subtotal($lines); $ship = shipping_for($sub); $short = array_filter($lines, fn($l) => $l['qty'] > $l['stock']);
shop_head('Giỏ hàng'); ?>
<h1>Giỏ hàng</h1>
<?php if (!$lines): ?><p class="empty">Giỏ hàng đang trống. <a href="<?= e(url()) ?>">Xem sản phẩm</a></p>
<?php else: ?>
<form method="post" class="cart"><?= csrf_field() ?>
  <button class="hide" name="update" tabindex="-1" aria-hidden="true"></button>
  <?php foreach ($lines as $l): ?>
  <div class="line"><img src="<?= e(img_url($l['image'])) ?>" alt="" width="72" height="96">
    <div><a href="<?= e(url('product.php?id=' . $l['product_id'])) ?>"><?= e($l['name']) ?></a><br><span class="muted"><?= e($l['color']) ?>, size <?= e($l['size']) ?></span>
    <?php if ($l['qty'] > $l['stock']): ?><br><span class="sale">Chỉ còn <?= $l['stock'] ?> sản phẩm, hãy giảm số lượng.</span><?php endif ?></div>
    <input type="number" name="qty[<?= $l['id'] ?>]" value="<?= $l['qty'] ?>" min="1" max="20" aria-label="Số lượng <?= e($l['name']) ?>">
    <b><?= money($l['unit'] * $l['qty']) ?></b>
    <button class="link" name="remove" value="<?= $l['id'] ?>" formnovalidate>Xoá</button></div>
  <?php endforeach ?>
  <div class="sum"><p><span>Tạm tính</span><span><?= money($sub) ?></span></p><p><span>Phí giao hàng</span><span><?= $ship ? money($ship) : 'Miễn phí' ?></span></p><p class="total"><span>Tổng cộng</span><b><?= money($sub + $ship) ?></b></p>
  <button class="btn ghost" name="update">Cập nhật giỏ</button> <button class="btn" name="checkout" value="1">Đặt hàng</button></div>
</form>
<?php endif; shop_foot();
