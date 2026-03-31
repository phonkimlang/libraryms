<?php
require_once __DIR__ . '/includes/auth.php';
if (loggedIn()) { header('Location: /lms/index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $u = trim($_POST['username']??'');
    $p = trim($_POST['password']??'');
    if (!$u||!$p) $err='Enter username and password.';
    elseif (!doLogin($u,$p)) $err='Incorrect username or password, or account is inactive.';
    else { header('Location: /lms/index.php'); exit; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — <?= APP_FULL_NAME ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/lms/assets/css/app.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-top" >
      <div class="auth-icon" style="display:flex;align-items:center;"><i class="fa-solid fa-book-open-reader fa-2xl" style="color: rgb(255, 255, 255);"></i></div>
      <div class="auth-title"><?= APP_FULL_NAME ?></div>
      <div class="auth-sub">Staff &amp; Administrator Portal</div>
    </div>
    <div class="auth-body">
      <?php if ($err): ?>
      <div class="flash flash-error" style="margin:0 0 14px;border-radius:var(--radius);">
        <i class="fas fa-times-circle"></i><span><?= h($err) ?></span>
      </div>
      <?php endif; ?>
      <form method="POST" class="auth-form">
        <div class="form-row">
          <label class="form-label">Username</label>
          <div class="input-icon">
            <i class="fas fa-user ico"></i>
            <input type="text" name="username" class="form-control" placeholder="Enter username"
                   value="<?= h($_POST['username']??'') ?>" required autofocus autocomplete="username">
          </div>
        </div>
        <div class="form-row">
          <label class="form-label">Password</label>
          <div class="input-icon">
            <i class="fas fa-lock ico"></i>
            <input type="password" name="password" class="form-control" placeholder="Enter password"
                   required autocomplete="current-password">
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:9px;">
          <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
      </form>
      <p class="auth-link">New staff member? <a href="/lms/register.php">Register here</a></p>
     
    </div>
  </div>
</div>
</body>
</html>
