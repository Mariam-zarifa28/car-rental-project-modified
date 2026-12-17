<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    need('customer');
    $from = $_POST['from'] ?? ''; $to = $_POST['to'] ?? ''; $car = (int)($_POST['car'] ?? 0);
    if (!valid_date($from) || !valid_date($to) || $from < date('Y-m-d') || $to <= $from) go('index.php', 'Invalid dates.');
    try {
        $db->beginTransaction();
        // Lock the car row so two customers cannot book it at the same moment
        $c = q("SELECT * FROM cars WHERE car_id=? AND status<>'out_of_service' FOR UPDATE", [$car])->fetch();
        $busy = q("SELECT COUNT(*) FROM reservations WHERE car_id=? AND status IN ('reserved','picked_up')
                   AND start_date < ? AND end_date > ?", [$car, $to, $from])->fetchColumn();
        if (!$c || $busy) { $db->rollBack(); go('index.php', 'Sorry, this car is not available for these dates.'); }
        $days = (new DateTime($from))->diff(new DateTime($to))->days;
        q('INSERT INTO reservations (user_id,car_id,start_date,end_date,total) VALUES (?,?,?,?,?)',
          [user()['user_id'], $car, $from, $to, $days * $c['daily_rate']]);
        log_res((int)$db->lastInsertId(), 'reserved');
        $db->commit();
    } catch (PDOException $x) {
        if ($db->inTransaction()) $db->rollBack();
        go('index.php', 'Reservation failed. Please try again.');
    }
    go('my.php', 'Car reserved successfully.');
}

$today = date('Y-m-d');
$from = valid_date($_GET['from'] ?? '') ? max($_GET['from'], $today) : $today;
$to = valid_date($_GET['to'] ?? '') && $_GET['to'] > $from ? $_GET['to'] : date('Y-m-d', strtotime("$from +1 day"));

$sql = "SELECT c.*, o.name AS office FROM cars c JOIN offices o ON o.office_id = c.office_id
        WHERE c.status<>'out_of_service' AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.car_id=c.car_id
        AND r.status IN ('reserved','picked_up') AND r.start_date < ? AND r.end_date > ?)";
$p = [$to, $from];
$filters = ['brand','model','year','color','category','transmission','fuel','seats','plate_id','office'];
foreach ($filters as $f) {
    $v = trim($_GET[$f] ?? '');
    if ($v === '') continue;
    $col = $f === 'office' ? 'o.name' : "c.$f";   // column names come only from the fixed list above
    $sql .= " AND $col LIKE ?"; $p[] = "%$v%";
}
if (is_numeric($_GET['max_price'] ?? '')) { $sql .= ' AND c.daily_rate <= ?'; $p[] = $_GET['max_price']; }
$cars = q($sql . ' ORDER BY c.daily_rate', $p)->fetchAll();

page_top('Search available cars'); ?>
<form class="row g-2 mb-4">
  <label class="col-6 col-md-3">Pick-up date<input class="form-control" type="date" name="from" id="from" value="<?= e($from) ?>" min="<?= $today ?>" required></label>
  <label class="col-6 col-md-3">Return date<input class="form-control" type="date" name="to" id="to" value="<?= e($to) ?>" required></label>
  <?php foreach ([...$filters, 'max_price'] as $f): ?>
    <label class="col-6 col-md-3"><?= ucwords(str_replace('_', ' ', $f)) ?><input class="form-control" name="<?= $f ?>" value="<?= e($_GET[$f] ?? '') ?>"></label>
  <?php endforeach ?>
  <div class="col-12"><button class="btn btn-primary">Search</button> <a href="index.php" class="btn btn-link">Clear</a></div>
</form>
<div class="row g-3">
<?php foreach ($cars as $c): ?>
  <div class="col-md-4"><div class="card car-card h-100"><div class="card-body">
    <h2 class="h5"><?= e("{$c['brand']} {$c['model']} {$c['year']}") ?></h2>
    <p><?= e("{$c['category']} · {$c['color']} · {$c['transmission']} · {$c['fuel']} · {$c['seats']} seats") ?><br>
       <?= e("{$c['plate_id']} · {$c['office']}") ?><br><strong>EGP <?= e($c['daily_rate']) ?> / day</strong></p>
    <?php if ((user()['role'] ?? '') === 'customer'): ?>
      <form method="post" data-confirm="Reserve this car?"><?= csrf() ?>
        <input type="hidden" name="car" value="<?= $c['car_id'] ?>"><input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>"><button class="btn btn-success">Reserve</button></form>
    <?php elseif (!user()): ?><a href="auth.php">Log in to reserve</a><?php endif ?>
  </div></div></div>
<?php endforeach ?>
<?php if (!$cars): ?><p>No cars match your search.</p><?php endif ?>
</div>
<?php page_end();
