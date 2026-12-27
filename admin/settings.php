<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
require_perm('admin');
$fields = ['shop_name' => 'Tên shop', 'hotline' => 'Hotline', 'address' => 'Địa chỉ', 'facebook' => 'Link Facebook', 'zalo' => 'Zalo (số điện thoại hoặc link)', 'shipping_fee' => 'Phí giao hàng (₫)', 'free_ship_from' => 'Miễn phí giao từ (₫, 0 là không áp dụng)', 'low_stock' => 'Báo sắp hết khi còn từ', 'bank_info' => 'Thông tin chuyển khoản'];
$nums = ['shipping_fee', 'free_ship_from', 'low_stock'];
if (is_post()) {
    try {
        switch (str_in($_POST, 'do')) {
            case 'save':
                $vals = [];
                foreach ($fields as $k => $l) {
                    $vals[$k] = str_in($_POST, $k, 1000);
                    if (in_array($k, $nums, true) && !preg_match('/^\d{1,9}$/', $vals[$k])) throw new AppError("$l phải là số.");
                }
                if ($vals['shop_name'] === '') throw new AppError('Hãy nhập tên shop.');
                foreach (['facebook', 'zalo'] as $k) $vals[$k] = social_link($vals[$k], $k);
                $color = strtolower(str_in($_POST, 'color', 7)) ?: setting('color');
                if (!preg_match('/^#[0-9a-f]{6}$/', $color)) throw new AppError('Mã màu chưa đúng. Ví dụ: #1f4d3a.');
                if (contrast_white($color) < 4.5) throw new AppError('Màu này quá sáng nên chữ trắng trên nút sẽ khó đọc. Hãy chọn màu đậm hơn.');
                $vals['color'] = $color;
                $old = setting('logo'); $up = $_FILES['logo'] ?? null;
                if ($up && is_string($up['name']) && $up['error'] !== UPLOAD_ERR_NO_FILE) $vals['logo'] = save_logo($up['tmp_name'], $up['error'], $up['name']);
                elseif (isset($_POST['del_logo'])) $vals['logo'] = '';
                foreach ($vals as $k => $v) q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
                if ($old !== '' && isset($vals['logo'])) delete_image_files($old);
                flash('Đã lưu cài đặt.');
                break;
            case 'cat':
                $id = int_in($_POST, 'id'); $name = str_in($_POST, 'name', 100);
                if (isset($_POST['del'])) { q('DELETE FROM categories WHERE id = ?', [$id]); flash('Đã xoá danh mục. Sản phẩm bên trong vẫn được giữ.'); break; }
                if ($name === '') throw new AppError('Hãy nhập tên danh mục.');
                try { $id ? q('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]) : q('INSERT INTO categories (name) VALUES (?)', [$name]); }
                catch (PDOException $x) { if ($x->getCode() !== '23000') throw $x; throw new AppError('Danh mục này đã có.'); }
                flash('Đã lưu danh mục.');
        }
    } catch (AppError $x) { flash($x->getMessage(), 'err'); }
    redirect('admin/settings.php');
}
admin_head('Cài đặt'); ?>
<div class="two"><section class="panel"><h2>Thông tin shop</h2><form method="post" class="stack" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="save">
<?php foreach ($fields as $k => $l): ?><label><?= $l ?> <?php if ($k === 'bank_info'): ?><textarea name="bank_info" rows="4" placeholder="Ngân hàng, số tài khoản, chủ tài khoản. Để trống nếu chỉ nhận COD."><?= e(setting($k)) ?></textarea><?php else: ?><input name="<?= $k ?>" value="<?= e(setting($k)) ?>" <?= in_array($k, $nums, true) ? 'type="number" min="0" required' : '' ?>><?php endif ?></label><?php endforeach ?>
<label>Màu chủ đạo <input type="color" name="color" value="<?= e(setting('color')) ?>"></label>
<label>Logo <input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
<?php if (setting('logo')): ?><div class="logobox"><?= brand_name() ?></div><label class="check"><input type="checkbox" name="del_logo"> Xoá logo, dùng lại tên shop</label><?php endif ?>
<p class="muted">Logo thay cho tên shop trên thanh đầu trang. Nên dùng PNG nền trong suốt, nét màu sáng vì thanh đầu trang có màu chủ đạo.</p>
<button class="btn">Lưu cài đặt</button></form></section>
<section class="panel"><h2>Danh mục sản phẩm</h2><?php foreach (rows('SELECT * FROM categories ORDER BY name') as $c): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="cat"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input name="name" value="<?= e($c['name']) ?>" required aria-label="Tên danh mục"><button class="btn ghost">Đổi tên</button><button class="link" name="del" value="1" onclick="return confirm('Xoá danh mục này?')">Xoá</button></form><?php endforeach ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="cat"><input name="name" placeholder="Danh mục mới" required aria-label="Danh mục mới"><button class="btn">Thêm</button></form></section></div>
<?php admin_foot();
