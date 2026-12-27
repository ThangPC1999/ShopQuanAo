<?php
require __DIR__ . '/../app/bootstrap.php'; require ROOT . '/app/layout_admin.php';
if (user() && !can('admin')) redirect('admin/workflow.php');
require_perm('admin');
$days = in_array(int_in($_GET, 'days'), [7, 14, 30], true) ? int_in($_GET, 'days') : 14;
$from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
$got = array_column(rows("SELECT DATE(created_at) d, COUNT(*) n, SUM(status IN ('cancelled','returned')) bad, SUM(IF(status IN ('cancelled','returned'), 0, total)) rev FROM orders WHERE created_at >= ? GROUP BY DATE(created_at)", [$from]), null, 'd');
$series = [];
for ($i = 0; $i < $days; $i++) { $d = date('Y-m-d', strtotime("$from +$i days")); $series[] = ['d' => $d, 'n' => (int)($got[$d]['n'] ?? 0), 'bad' => (int)($got[$d]['bad'] ?? 0), 'rev' => (int)($got[$d]['rev'] ?? 0)]; }
$today = end($series); $prev = $series[count($series) - 2];
$max = max(array_column($series, 'n'));
$step = 1; foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000] as $s) { $step = $s; if ($s * 4 >= $max) break; }
$top = $step * 4; $peak = array_search($max, array_column($series, 'n'));
$open = (int)val("SELECT COUNT(*) FROM orders WHERE status IN ('new','confirmed','packing')");
$low = (int)setting('low_stock');
$inv = row('SELECT COALESCE(SUM(v.stock),0) units, COALESCE(SUM(v.stock <= ?),0) low FROM variants v JOIN products p ON p.id = v.product_id WHERE v.active = 1 AND p.active = 1', [$low]);
$lows = rows('SELECT v.id, v.size, v.color, v.stock, v.sku, p.name FROM variants v JOIN products p ON p.id = v.product_id WHERE v.active = 1 AND p.active = 1 AND v.stock <= ? ORDER BY v.stock, p.name LIMIT 8', [$low]);
$best = rows("SELECT i.product_name, SUM(i.qty) n, SUM(i.qty * i.price) rev FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.created_at >= ? AND o.status NOT IN ('cancelled','returned') GROUP BY i.product_name ORDER BY n DESC LIMIT 8", [$from]);
admin_head('Tổng quan'); ?>
<div class="tiles">
  <div><span>Đơn hôm nay</span><b><?= $today['n'] ?></b><small>Hôm qua: <?= $prev['n'] ?></small></div>
  <div><span>Doanh thu hôm nay</span><b><?= money($today['rev']) ?></b><small>Hôm qua: <?= money($prev['rev']) ?></small></div>
  <a href="workflow.php"><span>Đơn chờ xử lý</span><b><?= $open ?></b><small>Mở quy trình đơn</small></a>
  <a href="stock.php?f=low"><span>Mặt hàng sắp hết</span><b><?= $inv['low'] ?></b><small>Tổng tồn: <?= number_format((int)$inv['units'], 0, ',', '.') ?> sản phẩm</small></a>
</div>
<section class="panel"><div class="ph"><h2>Số đơn mỗi ngày</h2><nav class="seg"><?php foreach ([7, 14, 30] as $n): ?><a href="?days=<?= $n ?>" <?= $n === $days ? 'aria-current="true"' : '' ?>><?= $n ?> ngày</a><?php endforeach ?></nav></div>
<div class="chart"><div class="ygrid" aria-hidden="true"><?php for ($i = 4; $i >= 0; $i--): ?><span><i><?= $i * $step ?></i></span><?php endfor ?></div>
<div class="cols"><?php foreach ($series as $i => $s): $label = date('d/m', strtotime($s['d'])); ?><div class="col" tabindex="0" aria-label="<?= "$label: {$s['n']} đơn, doanh thu " . money($s['rev']) ?>">
<div class="plot"><?php if ($s['n']): ?><div class="mark" style="height:<?= round($s['n'] / $top * 100, 2) ?>%"><?php if ($i === $peak): ?><em><?= $s['n'] ?></em><?php endif ?></div><?php endif ?></div>
<span class="x"><?= $days < 30 || ($days - 1 - $i) % 5 === 0 ? $label : '' ?></span><div class="tip <?= $i > $days * .7 ? 'r' : ($i < $days * .3 ? 'l' : '') ?>"><b><?= $s['n'] ?> đơn</b><br><?= $label ?><br><?= money($s['rev']) ?></div></div><?php endforeach ?></div></div>
<details><summary>Xem dạng bảng</summary><table><tr><th>Ngày</th><th class="n">Số đơn</th><th class="n">Huỷ / hoàn</th><th class="n">Doanh thu</th></tr><?php foreach (array_reverse($series) as $s): ?><tr><td><?= date('d/m/Y', strtotime($s['d'])) ?></td><td class="n"><?= $s['n'] ?></td><td class="n"><?= $s['bad'] ?></td><td class="n"><?= money($s['rev']) ?></td></tr><?php endforeach ?></table></details>
<p class="muted">Doanh thu tính theo ngày đặt, gồm phí giao hàng, không gồm đơn huỷ và đơn hoàn.</p></section>
<div class="two"><section class="panel"><h2>Sắp hết hàng (còn từ <?= $low ?> trở xuống)</h2><?php if (!$lows): ?><p class="muted">Không có mặt hàng nào sắp hết.</p><?php else: ?><table><tr><th>Sản phẩm</th><th class="n">Còn</th></tr><?php foreach ($lows as $l): ?><tr><td><a href="stock.php?q=<?= e(urlencode($l['sku'])) ?>"><?= e($l['name']) ?></a><br><small><?= e($l['color']) ?>, size <?= e($l['size']) ?></small></td><td class="n"><b><?= $l['stock'] ?></b></td></tr><?php endforeach ?></table><?php endif ?></section>
<section class="panel"><h2>Bán chạy trong <?= $days ?> ngày</h2><?php if (!$best): ?><p class="muted">Chưa có đơn hàng trong thời gian này.</p><?php else: ?><table><tr><th>Sản phẩm</th><th class="n">Đã bán</th><th class="n">Tiền hàng</th></tr><?php foreach ($best as $b): ?><tr><td><?= e($b['product_name']) ?></td><td class="n"><?= $b['n'] ?></td><td class="n"><?= money($b['rev']) ?></td></tr><?php endforeach ?></table><?php endif ?></section></div>
<?php admin_foot();
