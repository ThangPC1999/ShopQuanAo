<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
$u = require_perm('orders');
if (is_post()) {
    $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : ''; $old = is_string($_POST['old'] ?? null) ? $_POST['old'] : '';
    if (!password_verify($old, val('SELECT password_hash FROM users WHERE id = ?', [$u['id']]))) flash('Mật khẩu hiện tại không đúng.', 'err');
    elseif (strlen($new) < 8) flash('Mật khẩu mới cần ít nhất 8 ký tự.', 'err');
    else { q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash('Đã đổi mật khẩu.'); }
    redirect('admin/account.php');
}
admin_head('Tài khoản'); ?>
<p><?= e($u['name']) ?>, <?= e($u['email']) ?>, vai trò <?= e(ROLES[$u['role']]) ?></p>
<form method="post" class="stack"><?= csrf_field() ?><label>Mật khẩu hiện tại <input type="password" name="old" required autocomplete="current-password"></label><label>Mật khẩu mới <input type="password" name="new" minlength="8" required autocomplete="new-password"></label><button class="btn">Đổi mật khẩu</button></form>
<?php admin_foot();
