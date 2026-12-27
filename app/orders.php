<?php
declare(strict_types=1);

const STATUSES = [
    'new' => 'Mới', 'confirmed' => 'Đã xác nhận', 'packing' => 'Đang đóng gói', 'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất', 'cancelled' => 'Đã huỷ', 'returned' => 'Hoàn hàng',
];
const REASONS = [
    'initial' => 'Tồn ban đầu', 'import' => 'Nhập kho', 'export' => 'Xuất / hao hụt', 'count' => 'Kiểm kho',
    'order' => 'Bán hàng', 'cancel' => 'Huỷ đơn', 'return' => 'Hoàn hàng',
];
/** Quy trình: trạng thái hiện tại => [trạng thái kế => [nhãn nút, vai trò được phép]] */
const FLOW = [
    'new' => ['confirmed' => ['Xác nhận đơn', ['admin', 'sales']], 'cancelled' => ['Huỷ đơn', ['admin', 'sales']]],
    'confirmed' => ['packing' => ['Bắt đầu đóng gói', ['admin', 'warehouse']], 'cancelled' => ['Huỷ đơn', ['admin', 'sales']]],
    'packing' => ['shipping' => ['Giao cho vận chuyển', ['admin', 'warehouse']], 'cancelled' => ['Huỷ đơn', ['admin', 'sales']]],
    'shipping' => ['completed' => ['Giao thành công', ['admin', 'sales', 'warehouse']], 'returned' => ['Khách trả hàng', ['admin', 'sales', 'warehouse']]],
    'completed' => ['returned' => ['Khách trả hàng', ['admin', 'sales']]],
    'cancelled' => [], 'returned' => [],
];
function next_steps(string $status, string $role): array {
    return array_filter(FLOW[$status], fn($s) => in_array($role, $s[1], true));
}
function price_of(array $p): int { return (int)($p['sale_price'] ?? $p['price']); }
function shipping_for(int $subtotal): int {
    $free = (int)setting('free_ship_from');
    return $free > 0 && $subtotal >= $free ? 0 : (int)setting('shipping_fee');
}

/** Nơi DUY NHẤT thay đổi tồn kho. Phải gọi trong transaction; không bao giờ để tồn kho âm. */
function change_stock(int $variant, int $delta, string $reason, ?int $order = null, ?int $user = null, string $note = ''): void {
    if ($delta === 0) return;
    $s = q('UPDATE variants SET stock = stock + ? WHERE id = ? AND stock + ? >= 0', [$delta, $variant, $delta]);
    if ($s->rowCount() !== 1) {
        $v = row('SELECT p.name, v.size, v.color, v.stock FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?', [$variant]);
        throw new AppError($v ? "{$v['name']} ({$v['color']}, {$v['size']}) chỉ còn {$v['stock']} sản phẩm." : 'Sản phẩm không tồn tại.');
    }
    q('INSERT INTO stock_movements (variant_id, delta, balance, reason, order_id, user_id, note)
       SELECT id, ?, stock, ?, ?, ?, ? FROM variants WHERE id = ?', [$delta, $reason, $order, $user, $note, $variant]);
}

function cart_lines(): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [];
    $in = implode(',', array_fill(0, count($cart), '?'));
    $lines = rows("SELECT v.id, v.size, v.color, v.sku, v.stock, p.id product_id, p.name, p.price, p.sale_price,
        (SELECT filename FROM product_images i WHERE i.product_id = p.id ORDER BY sort, id LIMIT 1) image
        FROM variants v JOIN products p ON p.id = v.product_id
        WHERE v.active = 1 AND p.active = 1 AND v.id IN ($in) ORDER BY v.id", array_keys($cart));
    foreach ($lines as &$l) { $l['qty'] = $cart[$l['id']]; $l['unit'] = price_of($l); }
    return $lines;
}
function cart_count(): int { return array_sum($_SESSION['cart'] ?? []); }
function subtotal(array $lines): int { return array_sum(array_map(fn($l) => $l['unit'] * $l['qty'], $lines)); }

function create_order(array $c, array $lines): string {
    return tx(function () use ($c, $lines) {
        $sub = subtotal($lines); $ship = shipping_for($sub);
        $chars = '23456789ABCDEFGHJKMNPQRSTUVWXYZ'; $rand = '';
        for ($i = 0; $i < 6; $i++) $rand .= $chars[random_int(0, strlen($chars) - 1)];
        $code = 'DH' . date('ymd') . $rand;
        q('INSERT INTO orders (code, customer_name, phone, address, note, subtotal, shipping_fee, total, payment_method, ip) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$code, $c['name'], $c['phone'], $c['address'], $c['note'], $sub, $ship, $sub + $ship, $c['payment'], $_SERVER['REMOTE_ADDR'] ?? '']);
        $id = (int)db()->lastInsertId();
        foreach ($lines as $l) {
            change_stock($l['id'], -$l['qty'], 'order', $id);
            q('INSERT INTO order_items (order_id, variant_id, product_name, size, color, sku, price, qty) VALUES (?,?,?,?,?,?,?,?)',
                [$id, $l['id'], $l['name'], $l['size'], $l['color'], $l['sku'], $l['unit'], $l['qty']]);
        }
        q("INSERT INTO order_logs (order_id, to_status, note) VALUES (?, 'new', 'Khách đặt hàng trên website')", [$id]);
        return $code;
    });
}

function advance_order(int $id, string $from, string $to, array $user, string $note = '', string $tracking = ''): void {
    if (!isset(FLOW[$from][$to])) throw new AppError('Bước chuyển trạng thái không hợp lệ.');
    if (!in_array($user['role'], FLOW[$from][$to][1], true)) throw new AppError('Bạn không có quyền thực hiện bước này.');
    tx(function () use ($id, $from, $to, $user, $note, $tracking) {
        // Điều kiện status = $from đảm bảo hai nhân viên bấm cùng lúc chỉ một người thành công.
        $s = q('UPDATE orders SET status = ?, assigned_to = COALESCE(assigned_to, ?) WHERE id = ? AND status = ?', [$to, $user['id'], $id, $from]);
        if ($s->rowCount() !== 1) throw new AppError('Đơn này vừa được người khác cập nhật. Hãy xem lại trạng thái mới nhất.');
        if ($to === 'shipping' && $tracking !== '') q('UPDATE orders SET tracking_code = ? WHERE id = ?', [$tracking, $id]);
        if ($to === 'completed') q('UPDATE orders SET paid = 1 WHERE id = ?', [$id]);
        if ($to === 'cancelled' || $to === 'returned') {
            foreach (rows('SELECT variant_id, qty FROM order_items WHERE order_id = ? ORDER BY variant_id', [$id]) as $i) {
                change_stock($i['variant_id'], $i['qty'], $to === 'cancelled' ? 'cancel' : 'return', $id, $user['id']);
            }
        }
        q('INSERT INTO order_logs (order_id, user_id, to_status, note) VALUES (?,?,?,?)', [$id, $user['id'], $to, $note]);
    });
}
function badge(string $status): string { return '<span class="badge s-' . e($status) . '">' . e(STATUSES[$status]) . '</span>'; }
