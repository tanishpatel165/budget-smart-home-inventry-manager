<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $u = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    if ($u && password_verify($pass, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_name'] = $u['full_name'];
        $_SESSION['currency'] = $u['currency_symbol'];
        redirect('index.php');
    }
    $error = 'Wrong email or password.';
}
$flash = flash();
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Budget Smart Home</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="auth"><div class="box">
<h1>Welcome back</h1><p class="sub">Budget Smart Home Inventory Manager</p>
<?php if ($flash): ?><div class="alert <?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <div class="form-row"><label>Email</label><input type="email" name="email" required value="<?= e($email) ?>"></div>
  <div class="form-row"><label>Password</label><input type="password" name="password" required></div>
  <button class="btn" style="width:100%">Log in</button>
</form>
<p style="text-align:center">New here? <a href="register.php">Create an account</a></p>
<script>
document.querySelectorAll('input[type=password]').forEach(function(i){
  var b=document.createElement('span'); b.textContent='👁';
  b.style.cssText='position:absolute;right:10px;top:34px;cursor:pointer';
  i.parentNode.style.position='relative'; i.parentNode.appendChild(b);
  b.onclick=function(){ i.type = i.type==='password' ? 'text' : 'password'; };
});
</script>
</div></div></body></html>

