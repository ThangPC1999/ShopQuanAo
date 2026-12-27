<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('products');
$id = int_in($_GET, 'id');
$p = $id ? (row('SELECT * FROM products WHERE id = ?', [$id]) ?? fail_page(404, 'Không tìm thấy sản phẩm.')) : ['name' => '', 'description' => '', 'price' => '', 'sale_price' => null, 'category_id' => null, 'active' => 1];
$errors = [];
if (is_post()) {
    $p = ['name' => str_in($_POST, 'name', 190), 'description' => str_in($_POST, 'description', 5000), 'price' => int_in($_POST, 'price', -1), 'active' => isset($_POST['active']) ? 1 : 0,
        'sale_price' => str_in($_POST, 'sale_price') === '' ? null : int_in($_POST, 'sale_price', -1), 'category_id' => int_in($_POST, 'category_id') ?: null];
    $saved = []; $gone = [];
    try {
        if ($p['name'] === '') throw new AppError('Hãy nhập tên sản phẩm.');
        if ($p['price'] < 0) throw new AppError('Giá bán chưa hợp lệ.');
        if ($p['sale_price'] !== null && ($p['sale_price'] < 0 || $p['sale_price'] >= $p['price'])) throw new AppError('Giá khuyến mãi phải thấp hơn giá bán.');
        if ($p['category_id'] && !val('SELECT 1 FROM categories WHERE id = ?', [$p['category_id']])) $p['category_id'] = null;
        $up = $_FILES['images'] ?? null;
        if ($up && is_array($up['name'])) foreach ($up['name'] as $i => $n) if ($up['error'][$i] !== UPLOAD_ERR_NO_FILE) $saved[] = save_image($up['tmp_name'][$i], $up['error'][$i], $n);
        $pid = tx(function () use ($id, $p, $u, $saved, &$gone) {
            $vals = [$p['name'], $p['description'], $p['price'], $p['sale_price'], $p['category_id'], $p['active']];
            if ($id) { q('UPDATE products SET name=?, description=?, price=?, sale_price=?, category_id=?, active=? WHERE id=?', [...$vals, $id]); $pid = $id; }
            else { q('INSERT INTO products (name, description, price, sale_price, category_id, active) VALUES (?,?,?,?,?,?)', $vals); $pid = (int)db()->lastInsertId(); }
            // Ảnh: xoá, chọn ảnh chính, thêm mới
            foreach ((array)($_POST['del_image'] ?? []) as $img) {
                $f = val('SELECT filename FROM product_images WHERE id = ? AND product_id = ?', [(int)$img, $pid]);
                if ($f) { q('DELETE FROM product_images WHERE id = ?', [(int)$img]); $gone[] = $f; }
            }
            $main = int_in($_POST, 'main_image');
            if ($main) { q('UPDATE product_images SET sort = 1 WHERE product_id = ? AND sort = 0', [$pid]); q('UPDATE product_images SET sort = 0 WHERE id = ? AND product_id = ?', [$main, $pid]); }
            foreach ($saved as $f) q('INSERT INTO product_images (product_id, filename, sort) VALUES (?,?,1)', [$pid, $f]);
            // Phân loại đã có: chỉ sửa tên/hiển thị; số lượng thay đổi ở trang Tồn kho để luôn có lịch sử
            $clean = fn($v, int $n) => is_string($v) ? mb_substr(trim($v), 0, $n) : '';
            foreach ((array)($_POST['var'] ?? []) as $vid => $v) {
                $size = $clean($v['size'] ?? '', 30); $color = $clean($v['color'] ?? '', 50);
                if ($size === '' || $color === '') throw new AppError('Size và màu không được để trống.');
                q('UPDATE variants SET size = ?, color = ?, active = ? WHERE id = ? AND product_id = ?', [$size, $color, isset($v['active']) ? 1 : 0, (int)$vid, $pid]);
            }
            foreach ((array)($_POST['new'] ?? []) as $v) {
                $size = $clean($v['size'] ?? '', 30); $color = $clean($v['color'] ?? '', 50); $n = $clean($v['stock'] ?? '', 9);
                if ($size === '' && $color === '') continue;
                if ($size === '' || $color === '') throw new AppError('Mỗi phân loại cần có cả size và màu.');
                if ($n !== '' && !preg_match('/^\d{1,6}$/', $n)) throw new AppError('Số lượng ban đầu chưa hợp lệ.');
                $sku = sprintf('SP%04d-%02d', $pid, 1 + (int)val('SELECT COUNT(*) FROM variants WHERE product_id = ?', [$pid]));
                q('INSERT INTO variants (product_id, size, color, sku) VALUES (?,?,?,?)', [$pid, $size, $color, $sku]);
                change_stock((int)db()->lastInsertId(), (int)$n, 'initial', null, $u['id']);
            }
            return $pid;
        });
        foreach ($gone as $f) delete_image_files($f);
        flash('Đã lưu sản phẩm.');
        redirect("admin/product.php?id=$pid");
    } catch (AppError $x) { $errors[] = $x->getMessage(); }
    catch (PDOException $x) { if ($x->getCode() !== '23000') throw $x; $errors[] = 'Có hai phân loại trùng cả size và màu. Mỗi cặp size, màu chỉ được xuất hiện một lần.'; }
    foreach ($saved as $f) delete_image_files($f);
    if ($saved) $errors[] = 'Ảnh vừa chọn chưa được lưu. Hãy chọn lại ảnh.';
}
$imgs = $id ? rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$id]) : [];
$vars = $id ? rows('SELECT * FROM variants WHERE product_id = ? ORDER BY id', [$id]) : [];
$cats = rows('SELECT * FROM categories ORDER BY name');
$redo = array_values(array_filter((array)($_POST['new'] ?? []), 'is_array'));
admin_head($id ? 'Sửa sản phẩm' : 'Thêm sản phẩm'); ?>
<?php foreach ($errors as $x): ?><p class="flash err" role="alert"><?= e($x) ?></p><?php endforeach ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="two"><section class="panel stack"><h2>Thông tin</h2>
<label>Tên sản phẩm <input name="name" value="<?= e($p['name']) ?>" required maxlength="190"></label>
<div class="pair"><label>Giá bán (₫) <input type="number" name="price" min="0" max="999999999" step="1" value="<?= e($p['price']) ?>" required></label><label>Giá khuyến mãi (₫) <input type="number" name="sale_price" min="0" max="999999999" step="1" value="<?= e($p['sale_price']) ?>" placeholder="Để trống nếu không giảm"></label></div>
<label>Danh mục <select name="category_id"><option value="">Chưa chọn</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $p['category_id'] === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
<label>Mô tả, chất liệu, bảng size <textarea name="description" rows="6" maxlength="5000"><?= e($p['description']) ?></textarea></label>
<label class="check"><input type="checkbox" name="active" <?= $p['active'] ? 'checked' : '' ?>> Hiển thị trên trang bán hàng</label></section>
<section class="panel"><h2>Hình ảnh</h2>
<?php if ($imgs): ?><div class="imgs"><?php foreach ($imgs as $n => $i): ?><div><img src="<?= e(img_url($i['filename'])) ?>" alt=""><label class="check"><input type="radio" name="main_image" value="<?= $i['id'] ?>" <?= !$n ? 'checked' : '' ?>> Ảnh chính</label><label class="check"><input type="checkbox" name="del_image[]" value="<?= $i['id'] ?>"> Xoá</label></div><?php endforeach ?></div><?php endif ?>
<label>Thêm ảnh <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple id="files"></label><div class="imgs" id="preview"></div><p class="muted">JPG, PNG hoặc WebP, tối đa 16 MB mỗi ảnh. Ảnh dọc tỉ lệ 3:4 hiển thị đẹp nhất.</p></section></div>
<section class="panel"><h2>Size, màu và số lượng</h2>
<?php if ($vars): ?><div class="scroll"><table><tr><th>SKU</th><th>Size</th><th>Màu</th><th class="n">Tồn</th><th>Đang bán</th></tr><?php foreach ($vars as $v): $r = $_POST['var'][$v['id']] ?? null; ?><tr><td><?= e($v['sku']) ?></td><td><input name="var[<?= $v['id'] ?>][size]" value="<?= e($r['size'] ?? $v['size']) ?>" required maxlength="30" aria-label="Size"></td><td><input name="var[<?= $v['id'] ?>][color]" value="<?= e($r['color'] ?? $v['color']) ?>" required maxlength="50" aria-label="Màu"></td><td class="n"><?php if (can('stock')): ?><a href="stock.php?q=<?= e(urlencode($v['sku'])) ?>"><?= $v['stock'] ?></a><?php else: ?><?= $v['stock'] ?><?php endif ?></td><td><input type="checkbox" name="var[<?= $v['id'] ?>][active]" aria-label="Đang bán" <?= ($r ? isset($r['active']) : $v['active']) ? 'checked' : '' ?>></td></tr><?php endforeach ?></table></div><p class="muted">Số lượng của các dòng đã có được nhập và xuất ở trang Tồn kho.</p><?php endif ?>
<h3>Thêm phân loại mới</h3>
<div class="filters"><label>Các size <input id="gs" placeholder="S, M, L, XL"></label><label>Các màu <input id="gc" placeholder="Đen, Trắng"></label><label>Số lượng mỗi loại <input id="gn" type="number" min="0" value="0"></label><button type="button" class="btn ghost" id="gen">Tạo các dòng</button></div>
<div class="scroll"><table id="news" hidden><thead><tr><th>Size</th><th>Màu</th><th>Số lượng ban đầu</th><th></th></tr></thead><tbody></tbody></table></div></section>
<button class="btn">Lưu sản phẩm</button> <a class="btn ghost" href="products.php">Quay lại</a></form>
<script>
let n = 0; const t = document.getElementById('news'), $ = i => document.getElementById(i);
function add(size, color, stock) {
  const r = t.tBodies[0].insertRow(), k = n++;
  [['size', size, 30], ['color', color, 50], ['stock', stock, 6]].forEach(([f, v, m]) => { const i = document.createElement('input'); i.name = `new[${k}][${f}]`; i.value = v; i.maxLength = m; i.setAttribute('aria-label', f); if (f === 'stock') i.inputMode = 'numeric'; r.insertCell().append(i); });
  const b = document.createElement('button'); b.type = 'button'; b.className = 'link'; b.textContent = 'Bỏ'; b.onclick = () => { r.remove(); t.hidden = !t.tBodies[0].rows.length; }; r.insertCell().append(b); t.hidden = false;
}
const split = s => s.split(',').map(x => x.trim()).filter(Boolean);
$('gen').onclick = () => { const s = split($('gs').value), c = split($('gc').value); if (!s.length || !c.length) { ($('gs').value ? $('gc') : $('gs')).focus(); return; } c.forEach(y => s.forEach(x => add(x, y, $('gn').value || 0))); $('gs').value = $('gc').value = ''; };
$('files').onchange = e => { $('preview').replaceChildren(...[...e.target.files].map(f => { const i = new Image(); i.src = URL.createObjectURL(f); i.alt = f.name; return i; })); };
(<?= json_encode($redo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>).forEach(v => add(v.size ?? '', v.color ?? '', v.stock ?? 0));
</script>
<?php admin_foot();
