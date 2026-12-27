<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout_shop.php';
$id = int_in($_GET, 'id');
$p = row('SELECT * FROM products WHERE id = ? AND active = 1', [$id]);
if (!$p) fail_page(404, 'Sản phẩm này không còn bán.');
$vars = rows('SELECT id, size, color, stock FROM variants WHERE product_id = ? AND active = 1 ORDER BY id', [$id]);
if (is_post()) {
    check_csrf();
    $size = str_in($_POST, 'size', 30); $color = str_in($_POST, 'color', 50); $qty = max(1, min(20, int_in($_POST, 'qty', 1)));
    $pick = array_values(array_filter($vars, fn($v) => $v['size'] === $size && $v['color'] === $color))[0] ?? null;
    if (!$pick) { flash('Hãy chọn màu và size.', 'err'); redirect("product.php?id=$id"); }
    $new = ($_SESSION['cart'][$pick['id']] ?? 0) + $qty;
    if ($new > $pick['stock']) { flash($pick['stock'] > 0 ? "Màu $color, size $size chỉ còn {$pick['stock']} sản phẩm." : "Màu $color, size $size đã hết hàng.", 'err'); redirect("product.php?id=$id"); }
    $_SESSION['cart'][$pick['id']] = $new;
    flash('Đã thêm vào giỏ hàng.');
    redirect('cart.php');
}
$imgs = array_column(rows('SELECT filename FROM product_images WHERE product_id = ? ORDER BY sort, id', [$id]), 'filename');
$colors = array_values(array_unique(array_column($vars, 'color'))); $sizes = array_values(array_unique(array_column($vars, 'size')));
$stock = array_sum(array_column($vars, 'stock'));
shop_head($p['name']); ?>
<div class="product">
  <div class="gallery">
    <img id="main" src="<?= e(img_url($imgs[0] ?? null, false)) ?>" alt="<?= e($p['name']) ?>" width="900" height="1200">
    <?php if (count($imgs) > 1): ?><div class="thumbs"><?php foreach ($imgs as $n => $f): ?><button type="button" data-full="<?= e(img_url($f, false)) ?>" aria-label="Xem ảnh <?= $n + 1 ?>"><img src="<?= e(img_url($f)) ?>" alt=""></button><?php endforeach ?></div><?php endif ?>
  </div>
  <div>
    <h1><?= e($p['name']) ?></h1><?= price_html($p) ?>
    <?php if ($stock < 1): ?><p class="flash err">Sản phẩm đang hết hàng.</p><?php else: ?>
    <form method="post" id="buy"><?= csrf_field() ?>
      <fieldset><legend>Màu</legend><?php foreach ($colors as $i => $c): ?><label class="opt"><input type="radio" name="color" value="<?= e($c) ?>" required <?= count($colors) === 1 ? 'checked' : '' ?>><span><?= e($c) ?></span></label><?php endforeach ?></fieldset>
      <fieldset><legend>Size</legend><?php foreach ($sizes as $s): ?><label class="opt"><input type="radio" name="size" value="<?= e($s) ?>" required <?= count($sizes) === 1 ? 'checked' : '' ?>><span><?= e($s) ?></span></label><?php endforeach ?></fieldset>
      <p id="left" class="muted" aria-live="polite">Chọn màu và size để xem số lượng còn.</p>
      <div class="buyrow"><label>Số lượng <input type="number" name="qty" value="1" min="1" max="20"></label><button class="btn">Thêm vào giỏ</button></div>
    </form><?php endif ?>
    <?php if ($p['description'] !== ''): ?><div class="desc"><?= nl2br(e($p['description'])) ?></div><?php endif ?>
  </div>
</div>
<script>
const vars = <?= json_encode($vars, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
document.querySelectorAll('[data-full]').forEach(b => b.onclick = () => document.getElementById('main').src = b.dataset.full);
const f = document.getElementById('buy');
if (f) {
  const btn = f.querySelector('.btn'), left = document.getElementById('left');
  const sync = () => {
    const color = f.color.value, size = f.size.value;
    f.querySelectorAll('[name=size]').forEach(i => i.parentNode.classList.toggle('none', !!color && !vars.some(v => v.color === color && v.size === i.value && v.stock > 0)));
    if (!color || !size) return;
    const v = vars.find(v => v.color === color && v.size === size), n = v ? v.stock : 0;
    left.textContent = n > 0 ? 'Còn ' + n + ' sản phẩm.' : 'Màu và size này đã hết hàng.';
    btn.disabled = n < 1; f.qty.max = Math.min(20, Math.max(1, n));
  };
  f.addEventListener('change', sync); sync();
}
</script>
<?php shop_foot();
