<?php
declare(strict_types=1);
define('ROOT', __DIR__);
date_default_timezone_set('Asia/Ho_Chi_Minh');
require ROOT . '/app/helpers.php';
require ROOT . '/app/orders.php';
// Khi đã có config.php thì trình cài đặt bị khoá vĩnh viễn.
if (is_file(ROOT . '/config.php')) { http_response_code(403); fail_page(403, 'Website đã được cài đặt.'); }
$need = [];
if (PHP_VERSION_ID < 80100) $need[] = 'PHP 8.1 trở lên (đang dùng ' . PHP_VERSION . ')';
foreach (['pdo_mysql', 'gd', 'mbstring'] as $x) if (!extension_loaded($x)) $need[] = "PHP extension $x";
if (!is_writable(ROOT)) $need[] = 'quyền ghi vào thư mục website';
if (!is_writable(ROOT . '/uploads')) $need[] = 'quyền ghi vào thư mục uploads';
$error = '';
$f = fn(string $k, string $d = '') => e(is_post() ? str_in($_POST, $k, 190) : $d);
if (is_post() && !$need) {
    try {
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $email = mb_strtolower(str_in($_POST, 'email', 190)); $name = str_in($_POST, 'name', 100);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new AppError('Hãy nhập tên và email quản trị hợp lệ.');
        if (strlen($pass) < 8) throw new AppError('Mật khẩu quản trị cần ít nhất 8 ký tự.');
        $config = ['db_host' => str_in($_POST, 'db_host') ?: 'localhost', 'db_name' => str_in($_POST, 'db_name'), 'db_user' => str_in($_POST, 'db_user'),
            'db_pass' => is_string($_POST['db_pass'] ?? null) ? $_POST['db_pass'] : ''];
        try { db(); } catch (PDOException $x) { throw new AppError('Không kết nối được database. Kiểm tra lại tên database, user và mật khẩu trong hPanel.'); }
        foreach (explode(";\n", str_replace("\r", '', file_get_contents(ROOT . '/database/schema.sql'))) as $sql) if (trim($sql) !== '') db()->exec($sql);
        $fresh = !val('SELECT COUNT(*) FROM users');
        tx(function () use ($fresh, $name, $email, $pass) {
            if (!$fresh) return;
            q("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,'admin')", [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $uid = (int)db()->lastInsertId();
            q("INSERT INTO settings (k, v) VALUES ('shop_name', ?)", [str_in($_POST, 'shop_name', 100) ?: 'Shop Quần Áo']);
            foreach (['Áo', 'Quần', 'Váy đầm', 'Áo khoác'] as $c) q('INSERT INTO categories (name) VALUES (?)', [$c]);
            if (!isset($_POST['demo'])) return;
            $cats = array_column(rows('SELECT id, name FROM categories'), 'id', 'name');
            foreach ([['Áo thun cotton basic', 'Áo', 189000, null, ['Trắng', 'Đen']], ['Áo sơ mi linen', 'Áo', 420000, 349000, ['Trắng', 'Xanh nhạt']],
                ['Quần jean ống đứng', 'Quần', 520000, null, ['Xanh đậm']], ['Quần tây lưng cao', 'Quần', 460000, null, ['Đen', 'Be']],
                ['Đầm suông cổ vuông', 'Váy đầm', 590000, 490000, ['Đỏ đô']], ['Áo khoác dù nhẹ', 'Áo khoác', 650000, null, ['Đen', 'Rêu']]] as [$n, $c, $price, $sale, $colors]) {
                q('INSERT INTO products (category_id, name, description, price, sale_price) VALUES (?,?,?,?,?)', [$cats[$c], $n, 'Sản phẩm mẫu. Hãy sửa mô tả và thêm ảnh trong trang quản trị.', $price, $sale]);
                $pid = (int)db()->lastInsertId(); $i = 0;
                foreach ($colors as $color) foreach (['S', 'M', 'L', 'XL'] as $k => $size) {
                    q('INSERT INTO variants (product_id, size, color, sku) VALUES (?,?,?,?)', [$pid, $size, $color, sprintf('SP%04d-%02d', $pid, ++$i)]);
                    change_stock((int)db()->lastInsertId(), [12, 20, 15, 4][$k], 'initial', null, $uid, 'Dữ liệu mẫu');
                }
            }
        });
        if (file_put_contents(ROOT . '/config.php', "<?php\nreturn " . var_export($config, true) . ";\n", LOCK_EX) === false) throw new AppError('Không ghi được file config.php.');
        redirect('admin/login.php');
    } catch (AppError $x) { $error = $x->getMessage(); }
    catch (Throwable $x) { error_log((string)$x); $error = 'Cài đặt thất bại. Xem file error_log để biết chi tiết.'; }
} ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cài đặt website</title><link rel="stylesheet" href="assets/shop.css"></head>
<body><main class="wrap"><form method="post" class="narrow"><h1>Cài đặt website</h1>
<?php if ($need): ?><p class="flash err">Hosting còn thiếu: <?= e(implode('; ', $need)) ?>.</p><?php endif ?>
<?php if ($error): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif ?>
<h2>Database (lấy trong hPanel)</h2>
<label>Máy chủ <input name="db_host" value="<?= $f('db_host', 'localhost') ?>" required></label>
<label>Tên database <input name="db_name" value="<?= $f('db_name') ?>" required placeholder="u123456789_shop"></label>
<label>User database <input name="db_user" value="<?= $f('db_user') ?>" required></label>
<label>Mật khẩu database <input name="db_pass" type="password" autocomplete="off"></label>
<h2>Shop và tài khoản quản trị</h2>
<label>Tên shop <input name="shop_name" value="<?= $f('shop_name', 'Shop Quần Áo') ?>" required></label>
<label>Tên của bạn <input name="name" value="<?= $f('name') ?>" required></label>
<label>Email đăng nhập <input name="email" type="email" value="<?= $f('email') ?>" required></label>
<label>Mật khẩu (ít nhất 8 ký tự) <input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
<label><input type="checkbox" name="demo" checked> Thêm 6 sản phẩm mẫu để xem thử</label>
<button class="btn">Cài đặt</button></form></main></body></html>
