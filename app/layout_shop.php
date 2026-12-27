<?php
declare(strict_types=1);
function shop_head(string $title): void {
    $shop = setting('shop_name'); ?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title === $shop ? $shop : "$title | $shop") ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('assets/shop.css')) ?>">
<?= brand_head() ?>
</head>
<body>
<header class="top"><div class="wrap">
  <a class="logo" href="<?= e(url()) ?>"><?= brand_name() ?></a>
  <form class="search" action="<?= e(url()) ?>" role="search"><input type="search" name="q" value="<?= e(str_in($_GET, 'q', 80)) ?>" placeholder="Tìm áo, quần, váy" aria-label="Tìm sản phẩm"></form>
  <nav><?= setting('hotline') !== '' ? hotline_link('Gọi ') : '' ?><a href="<?= e(url('order.php')) ?>">Tra cứu đơn</a><a href="<?= e(url('cart.php')) ?>">Giỏ hàng (<?= cart_count() ?>)</a></nav>
</div></header>
<main class="wrap"><?= flashes() ?>
<?php }
function shop_foot(): void { ?>
</main>
<footer><div class="wrap">
  <strong><?= e(setting('shop_name')) ?></strong>
  <?php if (setting('address')): ?><span><?= e(setting('address')) ?></span><?php endif ?>
  <?php if (setting('hotline')): ?><?= hotline_link('Hotline ') ?><?php endif ?>
  <?php foreach (['facebook' => 'Facebook', 'zalo' => 'Zalo'] as $k => $l): if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener"><?= $l ?></a><?php endif; endforeach ?>
</div></footer>
</body></html>
<?php }
function price_html(array $p): string {
    return $p['sale_price'] !== null
        ? '<span class="price"><b class="sale">' . money($p['sale_price']) . '</b> <s>' . money($p['price']) . '</s></span>'
        : '<span class="price"><b>' . money($p['price']) . '</b></span>';
}
