<?php
declare(strict_types=1);

/** Lỗi nghiệp vụ: nội dung được phép hiển thị cho người dùng. */
class AppError extends RuntimeException {}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v): string { return number_format((int)$v, 0, ',', '.') . ' ₫'; }
function dt(string $v): string { return date('H:i d/m/Y', strtotime($v)); }

function base_path(): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return preg_replace('~/admin$~', '', $dir);
}
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url($path) . '?v=' . (@filemtime(ROOT . '/' . $path) ?: 1); }
function redirect(string $path): never { header('Location: ' . url($path), true, 303); exit; }

/** Tham số dạng chuỗi; bỏ qua mảng để tránh lỗi kiểu khi ai đó sửa request. */
function str_in(array $src, string $key, int $max = 500): string {
    $v = $src[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function int_in(array $src, string $key, int $default = 0): int {
    $v = $src[$key] ?? null;
    return is_string($v) && preg_match('/^-?\d{1,9}$/', trim($v)) ? (int)$v : $default;
}

/* ---------- Database ---------- */
function connect(array $c): PDO {
    $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
}
function db(): PDO {
    static $pdo;
    return $pdo ??= connect($GLOBALS['config']);
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function tx(callable $fn) {
    db()->beginTransaction();
    try { $r = $fn(); db()->commit(); return $r; }
    catch (Throwable $t) { if (db()->inTransaction()) db()->rollBack(); throw $t; }
}
/** Chuỗi tìm kiếm an toàn cho LIKE. */
function like(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

function setting(string $k): string {
    static $all;
    $all ??= array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    $defaults = ['shop_name' => 'Shop Quần Áo', 'hotline' => '', 'address' => '', 'shipping_fee' => '30000',
        'free_ship_from' => '500000', 'bank_info' => '', 'low_stock' => '5', 'facebook' => '', 'zalo' => '', 'color' => '#1f4d3a', 'logo' => ''];
    return $all[$k] ?? $defaults[$k] ?? '';
}

/* ---------- CSRF, thông báo ---------- */
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function check_csrf(): void {
    // Khi file tải lên vượt post_max_size, PHP xoá sạch $_POST.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        fail_page(413, 'Dữ liệu tải lên quá lớn. Hãy chọn ít ảnh hơn hoặc ảnh nhẹ hơn.');
    }
    if (!hash_equals(csrf(), str_in($_POST, 'csrf', 100))) {
        fail_page(419, 'Phiên làm việc đã hết hạn. Hãy quay lại, tải lại trang và thử lần nữa.');
    }
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): string {
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $h .= '<p class="flash ' . e($t) . '" role="status">' . e($m) . '</p>';
    unset($_SESSION['flash']);
    return $h;
}
function fail_page(int $code, string $msg): never {
    http_response_code($code);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Có lỗi</title>'
       . '<body style="font:16px/1.6 sans-serif;max-width:34rem;margin:15vh auto;padding:0 1rem"><p>' . e($msg)
       . '</p><p><a href="' . e(url()) . '">Về trang chủ</a></p>';
    exit;
}

/* ---------- Đăng nhập và phân quyền ---------- */
const ROLES = ['admin' => 'Quản trị', 'sales' => 'Bán hàng', 'warehouse' => 'Kho'];
const PERMS = [
    'orders' => ['admin', 'sales', 'warehouse'],
    'products' => ['admin', 'sales'],
    'stock' => ['admin', 'warehouse'],
    'payment' => ['admin', 'sales'],
    'admin' => ['admin'],
];
function user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? row('SELECT id, name, email, role FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]) : null;
    }
    return $u;
}
function can(string $perm): bool { $u = user(); return $u && in_array($u['role'], PERMS[$perm], true); }
function require_perm(string $perm): array {
    if (!user()) redirect('admin/login.php');
    if (!can($perm)) fail_page(403, 'Tài khoản của bạn không có quyền vào trang này.');
    if (is_post()) check_csrf();
    return user();
}

/* ---------- Ảnh ---------- */
function img_url(?string $file, bool $thumb = true): string {
    return $file ? url('uploads/' . ($thumb ? 's_' : '') . $file) : url('assets/placeholder.svg');
}
/** Kiểm tra file tải lên và đọc thành ảnh GD, đã xoay đúng chiều. */
function read_image(string $tmp, int $error, string $name): GdImage {
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) throw new AppError("Ảnh \"$name\" quá lớn (tối đa 16 MB).");
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) throw new AppError("Không tải được ảnh \"$name\". Hãy thử lại.");
    $info = @getimagesize($tmp);
    $readers = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($readers[$info[2]])) throw new AppError("\"$name\" không phải ảnh JPG, PNG hoặc WebP.");
    if ($info[0] * $info[1] > 50_000_000) throw new AppError("Ảnh \"$name\" có độ phân giải quá cao (tối đa 50 megapixel).");
    $src = @$readers[$info[2]]($tmp);
    if (!$src) throw new AppError("Ảnh \"$name\" bị hỏng.");
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $angle = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($tmp) ?: [])['Orientation'] ?? 0] ?? 0;
        if ($angle) $src = imagerotate($src, $angle, 0);
    }
    return $src;
}
/** Thu nhỏ và ghi lại thành JPEG (loại bỏ mọi nội dung lạ trong file gốc). */
function save_image(string $tmp, int $error, string $name): string {
    $src = read_image($tmp, $error, $name);
    $file = bin2hex(random_bytes(12)) . '.jpg';
    foreach (['' => 1600, 's_' => 700] as $prefix => $max) {
        $w = imagesx($src); $h = imagesy($src);
        $r = min(1, $max / max($w, $h));
        $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        if (!imagejpeg($dst, ROOT . '/uploads/' . $prefix . $file, 85)) throw new AppError('Không ghi được ảnh. Kiểm tra quyền ghi của thư mục uploads.');
    }
    return $file;
}
/** Logo lưu dạng PNG để giữ nền trong suốt. */
function save_logo(string $tmp, int $error, string $name): string {
    $src = read_image($tmp, $error, $name);
    $w = imagesx($src); $h = imagesy($src); $r = min(1, 600 / $w, 160 / $h);
    $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $file = 'logo-' . bin2hex(random_bytes(8)) . '.png';
    if (!imagepng($dst, ROOT . '/uploads/' . $file)) throw new AppError('Không ghi được logo. Kiểm tra quyền ghi của thư mục uploads.');
    return $file;
}
/** Độ tương phản của màu nền với chữ trắng (chuẩn WCAG, cần từ 4,5 để dễ đọc). */
function contrast_white(string $hex): float {
    $c = array_map(function ($x) { $v = hexdec($x) / 255; return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4; }, str_split(substr($hex, 1), 2));
    return 1.05 / (0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2] + 0.05);
}
/** Chuẩn hoá link mạng xã hội; chỉ nhận đúng tên miền để không lưu link lạ. */
function social_link(string $v, string $type): string {
    if ($v === '') return '';
    if ($type === 'zalo' && preg_match('/^\+?\d{9,15}$/', $n = preg_replace('/[\s.\-()]/', '', $v))) return 'https://zalo.me/' . ltrim($n, '+');
    if (!preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
    $hosts = $type === 'zalo' ? 'zalo\.me' : '(facebook\.com|fb\.com|m\.me)';
    if (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match("~^https?://([a-z0-9-]+\.)*$hosts/.+~i", $v)) {
        throw new AppError($type === 'zalo' ? 'Zalo chưa đúng. Nhập số điện thoại hoặc link zalo.me.' : 'Link Facebook chưa đúng. Ví dụ: https://facebook.com/tenshop.');
    }
    return $v;
}
function hotline_link(string $text): string {
    return '<a class="hotline" href="tel:' . e(preg_replace('/[^\d+]/', '', setting('hotline'))) . '">' . e($text . setting('hotline')) . '</a>';
}
function brand_head(): string {
    $logo = setting('logo');
    return '<style>:root{--green:' . e(setting('color')) . '}</style><link rel="icon" href="' . e($logo ? url('uploads/' . $logo) : url('assets/placeholder.svg')) . '">';
}
function brand_name(): string {
    $logo = setting('logo');
    return $logo ? '<img class="brandlogo" src="' . e(url('uploads/' . $logo)) . '" alt="' . e(setting('shop_name')) . '">' : e(setting('shop_name'));
}
function delete_image_files(string $file): void {
    foreach (['', 's_'] as $p) @unlink(ROOT . '/uploads/' . $p . basename($file));
}
