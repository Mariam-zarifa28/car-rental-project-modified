<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$db = new PDO('mysql:host=127.0.0.1;dbname=car_rental;charset=utf8mb4', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Invalid request');

function q(string $sql, array $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf() { return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function user() { return $_SESSION['user'] ?? null; }
function go(string $url, string $msg = '') { if ($msg) $_SESSION['msg'] = $msg; header("Location: $url"); exit; }
function need(string $role) { if ((user()['role'] ?? '') !== $role) go('auth.php', "Please log in as $role."); }
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }

/* Adds a payment without exceeding the remaining balance */
function pay(int $id, string $method) {
    global $db;
    $db->beginTransaction();
    $r = q("SELECT total FROM reservations WHERE reservation_id=? AND status<>'cancelled' FOR UPDATE", [$id])->fetch();
    $due = $r ? $r['total'] - q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE reservation_id=?', [$id])->fetchColumn() : 0;
    if ($due > 0) q('INSERT INTO payments (reservation_id,amount,method) VALUES (?,?,?)', [$id, $due, $method === 'cash' ? 'cash' : 'card']);
    $db->commit();
}

/* Changes a car status, keeps the status history and the maintenance records up to date */
function set_status(int $car, string $status, string $note = '') {
    q('UPDATE cars SET status=? WHERE car_id=?', [$status, $car]);
    q('INSERT INTO car_status_log (car_id,status) VALUES (?,?)', [$car, $status]);
    if ($status === 'out_of_service')
        q('INSERT INTO maintenance (car_id,start_date,description) VALUES (?,CURDATE(),?)', [$car, $note !== '' ? $note : 'No description']);
    elseif ($status === 'active')
        q('UPDATE maintenance SET end_date=CURDATE() WHERE car_id=? AND end_date IS NULL', [$car]);
}

/* Records every change of a reservation status (created, picked_up, returned, cancelled) */
function log_res(int $id, string $status) {
    q('INSERT INTO reservation_log (reservation_id,status) VALUES (?,?)', [$id, $status]);
}

function table(array $rows) {
    if (!$rows) { echo '<p class="text-muted">No records found.</p>'; return; }
    echo '<div class="table-responsive"><table class="table table-striped table-sm"><tr>';
    foreach (array_keys($rows[0]) as $h) echo '<th>' . e(ucwords(str_replace('_', ' ', $h))) . '</th>';
    echo '</tr>';
    foreach ($rows as $row) { echo '<tr>'; foreach ($row as $v) echo '<td>' . e($v) . '</td>'; echo '</tr>'; }
    echo '</table></div>';
}

function page_top(string $title) {
    $u = user();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . e($title) . '</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head><body><nav class="navbar navbar-dark bg-dark"><div class="container">
<a class="navbar-brand" href="index.php">Car Rental</a><div class="menu"><a href="index.php">Search</a>';
    if (!$u) echo '<a href="auth.php">Login / Register</a>';
    else {
        if ($u['role'] === 'admin') echo '<a href="admin.php">Manage</a><a href="reports.php">Reports</a>';
        else echo '<a href="my.php">My Reservations</a>';
        // logout is a POST form protected by the CSRF token
        echo '<form method="post" action="auth.php" class="d-inline">' . csrf() . '<button name="logout" value="1">Logout (' . e($u['full_name']) . ')</button></form>';
    }
    echo '</div></div></nav><main class="container py-4"><h1 class="h3 mb-3">' . e($title) . '</h1>';
    if (!empty($_SESSION['msg'])) { echo '<div class="alert alert-info">' . e($_SESSION['msg']) . '</div>'; unset($_SESSION['msg']); }
}
function page_end() { echo '</main><script src="assets/app.js"></script></body></html>'; }

