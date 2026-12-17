<?php
require 'config.php';
need('admin');
// The four queries are read from reports.sql (same order), so SQL is written only once
$queries = array_values(array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/reports.sql')))));
$type = (int)($_GET['type'] ?? 0);
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$day = $_GET['day'] ?? date('Y-m-d');
if (!valid_date($from) || !valid_date($to) || !valid_date($day)) go('reports.php', 'Invalid date.');
if ($to < $from) go('reports.php', 'End date must not be before start date.');
$customer = (int)($_GET['customer'] ?? 0);
$params = [1 => ['from' => $from, 'to' => $to],
           2 => ['d1' => $day, 'd2' => $day, 'd3' => $day, 'd4' => $day],
           3 => ['customer' => $customer], 4 => ['from' => $from, 'to' => $to]];
$titles = [1 => 'Reservations within a period', 2 => 'Status of all cars on a day', 3 => 'Reservations of a customer', 4 => 'Daily payments'];
page_top('Reports');
foreach ($titles as $n => $t): ?>
<form class="row g-2 mb-2 align-items-center"><input type="hidden" name="type" value="<?= $n ?>">
  <strong class="col-md-4"><?= $t ?></strong>
<?php if ($n === 2): ?><div class="col-md-3"><input class="form-control" type="date" name="day" value="<?= e($day) ?>"></div>
<?php elseif ($n === 3): ?><div class="col-md-3"><select class="form-select" name="customer"><?php foreach (q("SELECT user_id,full_name FROM users WHERE role='customer'") as $u)
  echo "<option value='{$u['user_id']}'" . ($u['user_id'] == $customer ? ' selected' : '') . '>' . e($u['full_name']) . '</option>'; ?></select></div>
<?php else: ?><div class="col-md-3"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><?php endif ?>
  <div class="col-md-2"><button class="btn btn-primary">Show</button></div></form>
<?php endforeach;
if (isset($titles[$type])) {
    echo '<h2 class="h5 mt-4">' . $titles[$type] . '</h2>';
    table(q($queries[$type - 1], $params[$type])->fetchAll());
}
page_end();
