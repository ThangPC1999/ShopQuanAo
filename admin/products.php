<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
require_perm('products');
$s = str_in($_GET, 'q', 80); $page = max(1, int_in($_GET, 'page', 1)); $per = 30; $w = '1=1'; $a = [];
if ($s !== '') { $w = 'p.name LIKE ?'; $a = [like($s)]; }
$total = (int)val("SELECT COUNT(*) FROM products p WHERE $w", $a);
$list = rows("SELECT p.*, c.name cat, (SELECT filename FROM product_images i WHERE i.product_id = p.id ORDER BY sort, id LIMIT 1) image, (SELECT COALESCE(SUM(stock),0) FROM variants v WHERE v.product_id = p.id AND v.active = 1) stock,
    (SELECT GROUP_CONCAT(DISTINCT size ORDER BY id SEPARATOR ', ') FROM variants v WHERE v.product_id = p.id AND v.active = 1) sizes
    FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $w ORDER BY p.id DESC LIMIT $per OFFSET " . ($page - 1) * $per, $a);
admin_head('Sản phẩm'); ?>
<div class="ph"><form class="filters"><input type="search" name="q" value="<?= e($s) ?>" placeholder="Tên sản phẩm" aria-label="Tìm sản phẩm"><button class="btn ghost">Tìm</button></form><a class="btn" href="product.php">Thêm sản phẩm</a></div>
<div class="scroll"><table><tr><th>Ảnh</th><th>Sản phẩm</th><th>Size</th><th class="n">Giá</th><th class="n">Tồn</th><th>Hiển thị</th></tr>
<?php foreach ($list as $p): ?><tr><td><img src="<?= e(img_url($p['image'])) ?>" alt="" width="48" height="64"></td><td><a href="product.php?id=<?= $p['id'] ?>"><b><?= e($p['name']) ?></b></a><br><small><?= e($p['cat'] ?? 'Chưa có danh mục') ?></small></td><td><?= e($p['sizes'] ?? '') ?></td><td class="n"><?= money(price_of($p)) ?><?php if ($p['sale_price'] !== null): ?><br><small><s><?= money($p['price']) ?></s></small><?php endif ?></td><td class="n"><?= $p['stock'] ?></td><td><?= $p['active'] ? 'Đang bán' : 'Đang ẩn' ?></td></tr><?php endforeach ?></table></div>
<?php if (!$list): ?><p class="muted">Chưa có sản phẩm nào.</p><?php endif; pager($total, $per, $page); admin_foot();
