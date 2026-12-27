<?php
require __DIR__ . '/../app/bootstrap.php';
if (user()) redirect(can('admin') ? 'admin/' : 'admin/workflow.php');
$error = ''; $email = mb_strtolower(str_in($_POST, 'email', 190));
if (is_post()) {
    check_csrf();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    if ((int)val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$email, $ip]) >= 8) $error = 'Bạn đã nhập sai nhiều lần. Hãy thử lại sau 15 phút.';
    else {
        $u = row('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true); $_SESSION['uid'] = $u['id']; unset($_SESSION['csrf']);
            q('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [$email, $ip]);
            redirect($u['role'] === 'admin' ? 'admin/' : 'admin/workflow.php');
        }
        q('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [$email, $ip]);
        $error = 'Email hoặc mật khẩu không đúng.';
    }
} ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Đăng nhập nhân viên</title><link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>"><?= brand_head() ?></head>
<body><main class="login"><h1>Đăng nhập nhân viên</h1><?php if ($error): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="stack"><?= csrf_field() ?><label>Email <input name="email" type="email" value="<?= e($email) ?>" required autocomplete="username" autofocus></label><label>Mật khẩu <input name="password" type="password" required autocomplete="current-password"></label><button class="btn">Đăng nhập</button></form></main></body></html>
