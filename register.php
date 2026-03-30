<?php
require_once __DIR__ . '/includes/auth.php';
if (loggedIn()) { header('Location: /lms/index.php'); exit; }
$errors=[];$success=false;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $full  = trim($_POST['full_name']??'');
    $uname = trim($_POST['username']??'');
    $email = trim($_POST['email']??'');
    $phone = trim($_POST['phone']??'');
    $pw    = $_POST['pwd']??'';
    $pw2   = $_POST['pwd2']??'';
    if (!$full)                               $errors[]='Full name is required.';
    if (strlen($uname)<3)                     $errors[]='Username must be at least 3 characters.';
    if (!preg_match('/^[a-zA-Z0-9_]+$/',$uname)) $errors[]='Username: letters, numbers, underscores only.';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Valid email is required.';
    if (strlen($pw)<6)                        $errors[]='Password must be at least 6 characters.';
    if ($pw!==$pw2)                           $errors[]='Passwords do not match.';
    if (!$errors) {
        $chk=db()->prepare("SELECT id FROM staff WHERE username=? OR email=?");
        $chk->execute([$uname,$email]);
        if ($chk->fetch()) $errors[]='Username or email already taken.';
    }
    if (!$errors) {
        $hash=password_hash($pw,PASSWORD_BCRYPT);
        db()->prepare("INSERT INTO staff (username,password,full_name,email,phone,role,status) VALUES (?,?,?,?,?,'librarian','inactive')")
           ->execute([$uname,$hash,$full,$email,$phone]);
        $success=true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register — <?= APP_FULL_NAME ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/lms/assets/css/app.css">
<style>
.pw-bar-wrap{height:4px;background:var(--border);border-radius:2px;margin-top:5px;overflow:hidden}
.pw-bar{height:100%;width:0;border-radius:2px;transition:width .3s,background .3s}
.pw-lbl{font-size:.71rem;margin-top:3px;min-height:14px}
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card" style="max-width:440px">
    <div class="auth-top">
      <div class="auth-icon"><i class="fa-solid fa-user fa-2xl" style="color: rgb(255, 255, 255);"></i></div>
      <div class="auth-title">Staff Registration</div>
      <div class="auth-sub"><?= APP_FULL_NAME ?></div>
    </div>
    <div class="auth-body">

    <?php if ($success): ?>
      <div style="text-align:center;padding:10px 0">
        <div style="width:56px;height:56px;background:var(--green-bg);border:2px solid var(--green);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:1.5rem;color:var(--green)">
          <i class="fas fa-check"></i>
        </div>
        <h3 style="color:var(--navy);margin-bottom:8px">Registration Submitted!</h3>
        <p style="font-size:.84rem;color:var(--muted);line-height:1.6;margin-bottom:16px">
          Your account is <strong>pending admin approval</strong>.<br>You can log in once an administrator activates it.
        </p>
        <div class="flash flash-info" style="border-radius:var(--radius);margin-bottom:16px;text-align:left">
          <i class="fas fa-info-circle"></i>
          <span>Role assigned: <strong>Librarian</strong>. Admin can upgrade this after approval.</span>
        </div>
        <a href="/lms/login.php" class="btn btn-primary" style="width:100%;justify-content:center">
          <i class="fas fa-sign-in-alt"></i> Back to Login
        </a>
      </div>

    <?php else: ?>
      <?php if ($errors): ?>
      <div class="flash flash-error" style="margin:0 0 14px;border-radius:var(--radius);flex-direction:column;gap:4px;">
        <div style="display:flex;align-items:center;gap:8px;"><i class="fas fa-times-circle"></i><strong>Please fix:</strong></div>
        <ul style="margin:4px 0 0 20px;font-size:.82rem;line-height:1.8">
          <?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <form method="POST" class="auth-form" id="regForm">
        <div class="form-row">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <div class="input-icon"><i class="fas fa-id-card ico"></i>
            <input type="text" name="full_name" class="form-control" placeholder="Your full name"
                   value="<?= h($_POST['full_name']??'') ?>" required>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div class="form-row">
            <label class="form-label">Username <span class="req">*</span></label>
            <div class="input-icon"><i class="fas fa-user ico"></i>
              <input type="text" name="username" class="form-control" placeholder="username"
                     value="<?= h($_POST['username']??'') ?>" required>
            </div>
            <div class="form-hint">Letters, numbers, _</div>
          </div>
          <div class="form-row">
            <label class="form-label">Phone</label>
            <div class="input-icon"><i class="fas fa-phone ico"></i>
              <input type="text" name="phone" class="form-control" placeholder="Optional"
                     value="<?= h($_POST['phone']??'') ?>">
            </div>
          </div>
        </div>

        <div class="form-row">
          <label class="form-label">Email <span class="req">*</span></label>
          <div class="input-icon"><i class="fas fa-envelope ico"></i>
            <input type="email" name="email" class="form-control" placeholder="you@email.com"
                   value="<?= h($_POST['email']??'') ?>" required>
          </div>
        </div>

        <div class="form-row">
          <label class="form-label">Password <span class="req">*</span></label>
          <div class="input-icon" style="position:relative">
            <i class="fas fa-lock ico"></i>
            <input type="password" name="pwd" id="pwd" class="form-control"
                   placeholder="Min. 6 characters" required style="padding-right:38px">
            <button type="button" id="togglePwd"
                    style="position:absolute;right:9px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:.82rem;padding:3px">
              <i class="fas fa-eye" id="eyeIcon"></i>
            </button>
          </div>
        
        </div>

        <div class="form-row">
          <label class="form-label">Confirm Password <span class="req">*</span></label>
          <div class="input-icon"><i class="fas fa-lock ico"></i>
            <input type="password" name="pwd2" id="pwd2" class="form-control"
                   placeholder="Re-enter password" required>
          </div>
          <div class="form-hint" id="matchLbl"></div>
        </div>

        <div class="flash flash-info" style="border-radius:var(--radius);font-size:.78rem">
          <i class="fas fa-info-circle"></i>
          <span>All self-registered accounts require <strong>admin approval</strong> before login.</span>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:9px">
          <i class="fas fa-paper-plane"></i>  Registration
        </button>
      </form>

      <p class="auth-link">Already have an account? <a href="/lms/login.php">Sign in</a></p>
    <?php endif; ?>

    </div>
  </div>
</div>
<script src="/lms/assets/js/app.js"></script>
<script>
  // Toggle password visibility
  document.getElementById('togglePwd')?.addEventListener('click',()=>{
    const i=document.getElementById('pwd');
    const e=document.getElementById('eyeIcon');
    i.type=i.type==='password'?'text':'password';
    e.className=i.type==='password'?'fas fa-eye':'fas fa-eye-slash';
  });
</script>
</body>
</html>
