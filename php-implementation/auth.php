<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['logout'])) { session_destroy(); header('Location: index.php'); exit; }
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (isset($_POST['register'])) {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $lic = trim($_POST['license'] ?? '');
        if (!$name || !$phone || !$lic || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8)
            go('auth.php', 'Fill all fields correctly (password: 8+ characters).');
        try {
            q('INSERT INTO users (full_name,email,password,phone,license_no) VALUES (?,?,?,?,?)',
              [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $lic]);
        } catch (PDOException $x) { go('auth.php', 'Email or license number already registered.'); }
        go('auth.php', 'Account created. You can log in now.');
    }
    $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
    if (!$u || !password_verify($pass, $u['password'])) go('auth.php', 'Wrong email or password.');
    session_regenerate_id(true);
    unset($u['password']);
    $_SESSION['user'] = $u;
    go($u['role'] === 'admin' ? 'admin.php' : 'index.php');
}
page_top('Account'); ?>
<div class="row g-4">
  <form method="post" class="col-md-6 vstack gap-2"><?= csrf() ?><h2 class="h5">Login</h2>
    <input class="form-control" type="email" name="email" placeholder="Email" required>
    <input class="form-control" type="password" name="password" placeholder="Password" required>
    <button class="btn btn-primary">Login</button></form>
  <form method="post" class="col-md-6 vstack gap-2"><?= csrf() ?><h2 class="h5">Create account</h2>
    <input class="form-control" name="name" placeholder="Full name" required>
    <input class="form-control" type="email" name="email" placeholder="Email" required>
    <input class="form-control" type="password" name="password" placeholder="Password (8+ characters)" minlength="8" required>
    <input class="form-control" name="phone" placeholder="Phone" required>
    <input class="form-control" name="license" placeholder="Driving license number" required>
    <button class="btn btn-success" name="register">Register</button></form>
</div>
<?php page_end();
