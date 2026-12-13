<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');

$error = '';
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) $error = 'Please enter your name (max 100 characters).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $error = 'Please enter a valid email.';
    elseif (strlen($pass) < 6) $error = 'Password must be at least 6 characters.';
    elseif ($pass !== $pass2) $error = 'Passwords do not match.';
    else {
        if (q('SELECT id FROM users WHERE email = ?', [$email])->fetch()) {
            $error = 'This email is already registered.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            q('INSERT INTO users (full_name, email, password_hash) VALUES (?,?,?)',
                [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            // Starter rooms and categories so the app is usable immediately
            foreach (['Kitchen', 'Living Room', 'Bedroom', 'Bathroom', 'Garage'] as $r) {
                q('INSERT INTO rooms (user_id, name) VALUES (?,?)', [$id, $r]);
            }
            $cats = ['Groceries' => '#16A34A', 'Electronics' => '#2563EB', 'Cleaning' => '#0891B2', 'Furniture' => '#D97706', 'Other' => '#64748B'];
            foreach ($cats as $c => $col) {
                q('INSERT INTO categories (user_id, name, color_hex) VALUES (?,?,?)', [$id, $c, $col]);
            }
            $pdo->commit();
            flash('Account created. Please log in.');
            redirect('login.php');
        }
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register - Budget Smart Home</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="auth"><div class="box">
<h1>Create account</h1><p class="sub">Budget Smart Home Inventory Manager</p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off"><?= csrf_field() ?>
  <div class="form-row"><label>Full name</label><input name="full_name" required maxlength="100" value="<?= e($name) ?>"></div>
  <div class="form-row"><label>Email</label><input type="email" name="email" required maxlength="150" value="<?= e($email) ?>"></div>
  <div class="form-row"><label>Password (min 6)</label><input type="password" name="password" required minlength="6"></div>
  <div class="form-row"><label>Confirm password</label><input type="password" name="password2" required minlength="6"></div>
  <button class="btn" style="width:100%">Register</button>
</form>
<p style="text-align:center">Already have an account? <a href="login.php">Log in</a></p>
<script>
document.querySelectorAll('input[type=password]').forEach(function(i){
  var b=document.createElement('span'); b.textContent='👁';
  b.style.cssText='position:absolute;right:10px;top:34px;cursor:pointer';
  i.parentNode.style.position='relative'; i.parentNode.appendChild(b);
  b.onclick=function(){ i.type = i.type==='password' ? 'text' : 'password'; };
});
</script>
</div></div></body></html>
