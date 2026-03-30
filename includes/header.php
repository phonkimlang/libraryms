<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/lms/assets/css/app.css">
</head>

<body>
  <div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-logo" style="margin-left: 0px;">
        <div class="auth-icon"><i class="fa-solid fa-book-open-reader fa-xl" style="color: rgb(255, 255, 255);"></i></div>
        <div>
          <div class="logo-text" style="font-family: 'Times New Roman', Times, serif; font-size: 24px; margin-right: 20px;"><?= APP_NAME ?></div>
          <div class="logo-sub" style="font-size: 14px;">Library System</div>
        </div>
      </div>
      <nav class="nav">
        <div class="nav-group" >
          <div class="nav-group-label">Main</div>
          <a href="/lms/index.php" class="nav-link <?= ($p ?? '') === 'dash'     ? 'active' : '' ?>"><i class="fas fa-th-large"></i> Dashboard</a>
          <a href="/lms/pages/catalog.php" class="nav-link <?= ($p ?? '') === 'catalog'  ? 'active' : '' ?>"><i class="fas fa-book"></i> Book Catalog</a>
          <a href="/lms/pages/borrow.php" class="nav-link <?= ($p ?? '') === 'borrow'   ? 'active' : '' ?>"><i class="fas fa-hand-holding-heart"></i> Borrow / Return</a>
          <a href="/lms/pages/records.php" class="nav-link <?= ($p ?? '') === 'records'  ? 'active' : '' ?>"><i class="fas fa-clipboard-list"></i> Borrow Register</a>
        </div>
        <div class="nav-group">
          <div class="nav-group-label">Students</div>
          <a href="/lms/pages/students.php" class="nav-link <?= ($p ?? '') === 'students' ? 'active' : '' ?>"><i class="fas fa-user-graduate"></i> Students</a>
          <a href="/lms/pages/add-student.php" class="nav-link <?= ($p ?? '') === 'addstu'   ? 'active' : '' ?>"><i class="fas fa-user-plus"></i> Add Student</a>
        </div>
        <?php if (isAdmin()): ?>
          <div class="nav-group">
            <div class="nav-group-label">Admin</div>
            <a href="/lms/pages/add-book.php" class="nav-link <?= ($p ?? '') === 'addbook'  ? 'active' : '' ?>"><i class="fas fa-plus-circle"></i> Add Book</a>
            <a href="/lms/pages/staff.php" class="nav-link <?= ($p ?? '') === 'staff'    ? 'active' : '' ?>"><i class="fas fa-users-cog"></i> Staff</a>
          </div>
        <?php endif; ?>
      </nav>
      <div class="sidebar-user">
        <div class="user-av"><?= strtoupper(substr($_SESSION['full_name'] ?? 'S', 0, 1)) ?></div>
        <div style="flex:1;min-width:0">
          <div class="user-name"><?= h($_SESSION['full_name'] ?? '') ?></div>
          <div class="user-role"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
        </div>
        <a href="/lms/logout.php" class="btn-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
      </div>
    </aside>

    <!-- Main -->
    <div class="main" style="font-family: 'Times New Roman', Times, serif, Haettenschweiler, 'Arial Narrow Bold', sans-serif;">
      <header class="topbar">
        <button class="topbar-menu"  id="menuBtn"><i class="fas fa-bars" ></i></button>
        <div class="topbar-title" style="font-size: 22px; color: white;"><b><?= h($pageTitle ?? APP_FULL_NAME) ?></b></div>
        <div class="topbar-date" style="color: white;"><i class="fas fa-calendar-alt" style="margin-right:8px;color: white;"></i><?= date('D, d M Y') ?></div>
      </header>

      <?php $fl = getFlash();
      if ($fl): ?>
        <div class="flash flash-<?= $fl['type'] ?>">
          <i class="fas fa-<?= $fl['type'] === 'success' ? 'check-circle' : ($fl['type'] === 'error' ? 'times-circle' : 'info-circle') ?>"></i>
          <span><?= $fl['msg'] ?></span>
          <button class="flash-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>

      <div class="page mb-20px">