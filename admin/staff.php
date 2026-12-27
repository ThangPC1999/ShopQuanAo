<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('admin');
if (is_post()) {
    try {
        $id = int_in($_POST, 'id'); $name = str_in($_POST, 'name', 100); $email = mb_strtolower(str_in($_POST, 'email', 190)); $role = str_in($_POST, 'role');
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; $active = isset($_POST['active']) ? 1 : 0;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(ROLES[$role])) throw new AppError('Hãy nhập đủ tên, email hợp lệ và vai trò.');
        if (($pass !== '' || !$id) && strlen($pass) < 8) throw new AppError('Mật khẩu cần ít nhất 8 ký tự.');
        if ($id === $u['id'] && (!$active || $role !== 'admin')) throw new AppError('Bạn không thể tự khoá hoặc tự hạ quyền tài khoản của mình.');
        try {
            if ($id) {
                q('UPDATE users SET name = ?, email = ?, role = ?, active = ? WHERE id = ?', [$name, $email, $role, $active, $id]);
                if ($pass !== '') q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            } else q('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
        } catch (PDOException $x) { if ($x->getCode() !== '23000') throw $x; throw new AppError('Email này đã có tài khoản.'); }
        flash('Đã lưu nhân viên ' . $name . '.');
    } catch (AppError $x) { flash($x->getMessage(), 'err'); }
    redirect('admin/staff.php');
}
$list = rows("SELECT u.*, (SELECT COUNT(DISTINCT order_id) FROM order_logs l WHERE l.user_id = u.id AND l.to_status IS NOT NULL AND l.created_at > NOW() - INTERVAL 30 DAY) done,
    (SELECT COUNT(*) FROM orders o WHERE o.assigned_to = u.id AND o.status IN ('new','confirmed','packing','shipping')) open FROM users u ORDER BY active DESC, name");
$form = function (?array $s) { ?><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?? 0 ?>">
<label>Tên <input name="name" value="<?= e($s['name'] ?? '') ?>" required maxlength="100"></label><label>Email đăng nhập <input type="email" name="email" value="<?= e($s['email'] ?? '') ?>" required></label>
<label>Vai trò <select name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>" <?= ($s['role'] ?? 'sales') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
<label><?= $s ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu (ít nhất 8 ký tự)' ?> <input type="password" name="password" minlength="8" <?= $s ? '' : 'required' ?> autocomplete="new-password"></label>
<?php if ($s): ?><label class="check"><input type="checkbox" name="active" <?= $s['active'] ? 'checked' : '' ?>> Được phép đăng nhập</label><?php endif ?><button class="btn"><?= $s ? 'Lưu' : 'Thêm nhân viên' ?></button></form><?php };
admin_head('Nhân viên'); ?>
<div class="two wide"><section class="panel"><table><tr><th>Nhân viên</th><th>Vai trò</th><th class="n">Đang giữ</th><th class="n">Đã xử lý (30 ngày)</th></tr>
<?php foreach ($list as $s): ?><tr><td><details><summary><b><?= e($s['name']) ?></b><?= $s['active'] ? '' : ' (đã khoá)' ?></summary><?php $form($s) ?></details><small><?= e($s['email']) ?></small></td><td><?= ROLES[$s['role']] ?></td><td class="n"><?= $s['open'] ?></td><td class="n"><?= $s['done'] ?></td></tr><?php endforeach ?></table></section>
<section class="panel"><h2>Thêm nhân viên</h2><?php $form(null) ?><p class="muted"><b>Bán hàng</b> xác nhận hoặc huỷ đơn, sửa sản phẩm và giá. <b>Kho</b> đóng gói, giao vận chuyển, nhập xuất kho. <b>Quản trị</b> làm được tất cả.</p></section></div>
<?php admin_foot();
