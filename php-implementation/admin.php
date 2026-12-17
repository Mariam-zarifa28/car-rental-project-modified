<?php
require 'config.php';
need('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $msg = 'Done.';
    try {
        if ($a === 'add') {
            $f = ['plate_id','brand','model','year','color','category','transmission','fuel','seats','daily_rate','office_id'];
            $v = array_map(fn($k) => trim($_POST[$k] ?? ''), $f);
            $d = array_combine($f, $v);
            if (in_array('', $v, true)) go('admin.php', 'All car fields are required.');
            if (!ctype_digit($d['year']) || $d['year'] < 1990 || $d['year'] > 2100) go('admin.php', 'Year must be between 1990 and 2100.');
            if (!ctype_digit($d['seats']) || $d['seats'] < 1 || $d['seats'] > 60) go('admin.php', 'Seats must be between 1 and 60.');
            if (!is_numeric($d['daily_rate']) || $d['daily_rate'] <= 0) go('admin.php', 'Daily rate must be greater than 0.');
            if (!in_array($d['transmission'], ['automatic','manual'], true) || !in_array($d['fuel'], ['petrol','diesel','electric','hybrid'], true))
                go('admin.php', 'Invalid transmission or fuel type.');
            $db->beginTransaction();
            q('INSERT INTO cars (' . implode(',', $f) . ') VALUES (?,?,?,?,?,?,?,?,?,?,?)', $v);
            set_status((int)$db->lastInsertId(), 'active');
            $db->commit();
        } elseif ($a === 'status') {
            $s = ($_POST['status'] ?? '') === 'out_of_service' ? 'out_of_service' : 'active';
            $db->beginTransaction();
            $old = q('SELECT status FROM cars WHERE car_id=? FOR UPDATE', [$id])->fetchColumn();
            if ($old === 'rented') $msg = 'Return the car first.';
            elseif ($old && $old !== $s) set_status($id, $s, trim($_POST['note'] ?? ''));
            $db->commit();
        } elseif ($a === 'pay') {
            pay($id, 'cash');
        } elseif ($a === 'pickup' || $a === 'return') {
            $db->beginTransaction();
            $r = q('SELECT r.*, c.status AS car_status,
                   (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.reservation_id=r.reservation_id) AS paid
                   FROM reservations r JOIN cars c ON c.car_id = r.car_id WHERE r.reservation_id=? FOR UPDATE', [$id])->fetch();
            $today = date('Y-m-d');
            if ($a === 'pickup' && $r && $r['status'] === 'reserved' && $r['car_status'] === 'active'
                && $r['start_date'] <= $today && $today < $r['end_date'] && $r['paid'] >= $r['total']) {
                q("UPDATE reservations SET status='picked_up', picked_up_at=NOW() WHERE reservation_id=?", [$id]);
                log_res($id, 'picked_up');
                set_status($r['car_id'], 'rented');
            } elseif ($a === 'return' && $r && $r['status'] === 'picked_up') {
                // the admin inspects the car: it goes back to service only if it is in good condition
                $after = ($_POST['after'] ?? '') === 'out_of_service' ? 'out_of_service' : 'active';
                q("UPDATE reservations SET status='returned', returned_at=NOW() WHERE reservation_id=?", [$id]);
                log_res($id, 'returned');
                set_status($r['car_id'], $after, trim($_POST['note'] ?? '') ?: 'Problem found at return');
            } else $msg = 'Not allowed: pick-up needs full payment, an active car and a date within the reservation.';
            $db->commit();
        }
    } catch (PDOException $x) {
        if ($db->inTransaction()) $db->rollBack();
        $msg = 'Operation failed. Check the values (plate ID must be unique).';
    }
    go('admin.php', $msg);
}

$cars = q('SELECT * FROM cars ORDER BY plate_id')->fetchAll();
$res = q("SELECT r.*, u.full_name, c.plate_id,
          (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.reservation_id=r.reservation_id) AS paid
          FROM reservations r JOIN users u ON u.user_id = r.user_id JOIN cars c ON c.car_id = r.car_id
          WHERE r.status IN ('reserved','picked_up') ORDER BY r.start_date")->fetchAll();
$maint = q("SELECT m.*, c.plate_id FROM maintenance m JOIN cars c ON c.car_id = m.car_id ORDER BY m.start_date DESC LIMIT 10")->fetchAll();
page_top('Manage cars and rentals'); ?>
<h2 class="h5">Register a new car</h2>
<form method="post" class="row g-2 mb-4"><?= csrf() ?><input type="hidden" name="action" value="add">
<?php foreach (['plate_id'=>'text','brand'=>'text','model'=>'text','year'=>'number','color'=>'text','category'=>'text','seats'=>'number','daily_rate'=>'number'] as $n => $t): ?>
  <div class="col-6 col-md-3"><input class="form-control" type="<?= $t ?>" min="1" step="any" name="<?= $n ?>" placeholder="<?= ucwords(str_replace('_', ' ', $n)) ?>" required></div>
<?php endforeach ?>
  <div class="col-md-3"><select class="form-select" name="transmission"><option>automatic</option><option>manual</option></select></div>
  <div class="col-md-3"><select class="form-select" name="fuel"><option>petrol</option><option>diesel</option><option>electric</option><option>hybrid</option></select></div>
  <div class="col-md-3"><select class="form-select" name="office_id"><?php foreach (q('SELECT * FROM offices') as $o) echo "<option value='{$o['office_id']}'>" . e($o['name']) . '</option>'; ?></select></div>
  <div class="col-md-3"><button class="btn btn-primary">Add car</button></div>
</form>
<h2 class="h5">Active reservations</h2>
<table class="table table-sm"><tr><th>#</th><th>Customer</th><th>Car</th><th>Dates</th><th>Paid / Total</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($res as $r): ?>
<tr><td><?= $r['reservation_id'] ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['plate_id']) ?></td>
<td><?= e("{$r['start_date']} to {$r['end_date']}") ?></td><td><?= e("{$r['paid']} / {$r['total']}") ?></td><td><?= e($r['status']) ?></td>
<td><form method="post" data-confirm="Confirm action?"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['reservation_id'] ?>">
<?php if ($r['paid'] < $r['total']): ?><button class="btn btn-sm btn-outline-success" name="action" value="pay">Cash payment</button><?php endif ?>
<?php if ($r['status'] === 'reserved'): ?>
  <button class="btn btn-sm btn-primary" name="action" value="pickup">Pickup</button>
<?php else: ?>
  <select class="form-select form-select-sm w-auto" name="after" title="Car condition after return"><option value="active">Car OK</option><option value="out_of_service">Needs maintenance</option></select>
  <input class="form-control form-control-sm w-auto" name="note" placeholder="Problem (if any)">
  <button class="btn btn-sm btn-primary" name="action" value="return">Return</button>
<?php endif ?></form></td></tr>
<?php endforeach ?></table>
<h2 class="h5">Cars</h2>
<table class="table table-sm"><tr><th>Plate</th><th>Car</th><th>Status</th><th>Change status</th></tr>
<?php foreach ($cars as $c): ?>
<tr><td><?= e($c['plate_id']) ?></td><td><?= e("{$c['brand']} {$c['model']}") ?></td><td><?= e($c['status']) ?></td>
<td><?php if ($c['status'] !== 'rented'): $s = $c['status'] === 'active' ? 'out_of_service' : 'active'; ?>
<form method="post" data-confirm="Change car status?"><?= csrf() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $c['car_id'] ?>">
<?php if ($s === 'out_of_service'): ?><input class="form-control form-control-sm w-auto" name="note" placeholder="Reason / maintenance note"><?php endif ?>
<button class="btn btn-sm btn-outline-secondary" name="status" value="<?= $s ?>">Set <?= str_replace('_', ' ', $s) ?></button></form><?php endif ?></td></tr>
<?php endforeach ?></table>
<h2 class="h5">Recent maintenance</h2>
<table class="table table-sm"><tr><th>Plate</th><th>From</th><th>To</th><th>Description</th></tr>
<?php foreach ($maint as $m): ?>
<tr><td><?= e($m['plate_id']) ?></td><td><?= e($m['start_date']) ?></td><td><?= e($m['end_date'] ?? 'ongoing') ?></td><td><?= e($m['description']) ?></td></tr>
<?php endforeach ?></table>
<?php page_end();

