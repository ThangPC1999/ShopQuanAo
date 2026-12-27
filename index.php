<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout_shop.php';
$cat = int_in($_GET, 'cat'); $search = str_in($_GET, 'q', 80); $sort = str_in($_GET, 'sort', 10); $page = max(1, int_in($_GET, 'page', 1));
$where = 'p.active = 1 AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id = p.id AND v.active = 1)'; $args = [];
if ($cat) { $where .= ' AND p.category_id = ?'; $args[] = $cat; }
if ($search !== '') { $where .= ' AND p.name LIKE ?'; $args[] = like($search); }
$orders = ['new' => 'p.id DESC', 'low' => 'COALESCE(p.sale_price, p.price), p.id', 'high' => 'COALESCE(p.sale_price, p.price) DESC, p.id'];
$sort = isset($orders[$sort]) ? $sort : 'new';
$per = 24; $total = (int)val("SELECT COUNT(*) FROM products p WHERE $where", $args);
$list = rows("SELECT p.*, (SELECT filename FROM product_images i WHERE i.product_id = p.id ORDER BY sort, id LIMIT 1) image,
    (SELECT SUM(stock) FROM variants v WHERE v.product_id = p.id AND v.active = 1) stock
    FROM products p WHERE $where ORDER BY {$orders[$sort]} LIMIT $per OFFSET " . ($page - 1) * $per, $args);
$cats = rows('SELECT * FROM categories ORDER BY name');
$name = $search !== '' ? "Kết quả cho \"$search\"" : (array_column($cats, 'name', 'id')[$cat] ?? 'Hàng mới về');
$link = fn(array $x) => url('?' . http_build_query(array_filter($x + ['cat' => $cat, 'q' => $search, 'sort' => $sort])));
shop_head($cat || $search !== '' ? $name : setting('shop_name')); ?>
<nav class="cats" aria-label="Danh mục">
  <a href="<?= e(url()) ?>" <?= !$cat ? 'aria-current="page"' : '' ?>>Tất cả</a>
  <?php foreach ($cats as $c): ?><a href="<?= e(url('?cat=' . $c['id'])) ?>" <?= $cat === $c['id'] ? 'aria-current="page"' : '' ?>><?= e($c['name']) ?></a><?php endforeach ?>
</nav>
<div class="listhead"><h1><?= e($name) ?></h1>
  <p>Sắp xếp: <?php foreach (['new' => 'Mới nhất', 'low' => 'Giá thấp', 'high' => 'Giá cao'] as $k => $label): ?><a href="<?= e($link(['sort' => $k])) ?>" <?= $sort === $k ? 'aria-current="true"' : '' ?>><?= $label ?></a> <?php endforeach ?></p></div>
<?php if (!$list): ?><p class="empty">Chưa có sản phẩm nào phù hợp. <a href="<?= e(url()) ?>">Xem tất cả sản phẩm</a></p><?php endif ?>
<div class="grid">
<?php foreach ($list as $p): ?>
  <a class="card" href="<?= e(url('product.php?id=' . $p['id'])) ?>">
    <img src="<?= e(img_url($p['image'])) ?>" alt="" loading="lazy" width="300" height="400">
    <span class="name"><?= e($p['name']) ?></span><?= price_html($p) ?>
    <?php if ($p['stock'] < 1): ?><span class="out">Hết hàng</span><?php endif ?>
  </a>
<?php endforeach ?>
</div>
<?php if ($total > $per): ?><nav class="pages" aria-label="Trang"><?php for ($i = 1; $i <= ceil($total / $per); $i++): ?><a href="<?= e($link(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor ?></nav><?php endif ?>
<?php shop_foot();
