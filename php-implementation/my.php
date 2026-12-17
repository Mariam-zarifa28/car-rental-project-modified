<?php
require 'config.php';
need('customer');
$uid = user()['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (!q('SELECT 1 FROM reservations WHERE reservation_id=? AND user_id=?', [$id, $uid])->fetch()) go('my.php', 'Not found.');
    if (isset($_POST['cancel'])) {
        $ok = q("UPDATE reservations SET status='cancelled' WHERE reservation_id=? AND status='reserved'
                 AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.reservation_id=?)", [$id, $id])->rowCount();
        if ($ok) log_res($id, 'cancelled');
        go('my.php', $ok ? 'Reservation cancelled.' : 'Paid or started reservations cannot be cancelled online.');
    }
    pay($id, 'card');
    go('my.php', 'Payment recorded.');
}
$rows = q("SELECT r.*, c.brand, c.model, c.plate_id, o.name AS office,
  (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.reservation_id=r.reservation_id) AS paid
  FROM reservations r JOIN cars c ON c.car_id = r.car_id JOIN offices o ON o.office_id = c.office_id
  WHERE r.user_id=? ORDER BY r.start_date DESC", [$uid])->fetchAll();
page_top('My reservations'); ?>
<div class="table-responsive"><table class="table"><tr><th>Car</th><th>Office</th><th>Dates</th><th>Total / Paid</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e("{$r['brand']} {$r['model']} ({$r['plate_id']})") ?></td><td><?= e($r['office']) ?></td>
<td><?= e("{$r['start_date']} to {$r['end_date']}") ?></td><td><?= e("{$r['total']} / {$r['paid']}") ?></td><td><?= e($r['status']) ?></td>
<td><form method="post" data-confirm="Are you sure?"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['reservation_id'] ?>">
<?php if ($r['status'] !== 'cancelled' && $r['paid'] < $r['total']): ?><button class="btn btn-sm btn-success" name="pay">Pay by card (demo)</button><?php endif ?>
<?php if ($r['status'] === 'reserved' && $r['paid'] == 0): ?><button class="btn btn-sm btn-outline-danger" name="cancel">Cancel</button><?php endif ?>
</form></td></tr>
<?php endforeach ?></table></div>
<?php page_end();
