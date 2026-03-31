<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Staff';
$p = 'staff';
$errors = [];
$edit = null;

// Delete
if (isset($_GET['del'])) {
  $id = (int)$_GET['del'];
  if ($id === (int)$_SESSION['uid']) flash('error', 'Cannot delete your own account.');
  else {
    db()->prepare("DELETE FROM staff WHERE id=?")->execute([$id]);
    flash('success', 'Account deleted.');
  }
  header('Location: staff.php');
  exit;
}
// Toggle
if (isset($_GET['toggle'])) {
  $id = (int)$_GET['toggle'];
  if ($id === (int)$_SESSION['uid']) flash('error', 'Cannot deactivate your own account.');
  else {
    db()->prepare("UPDATE staff SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
    flash('success', 'Status updated.');
  }
  header('Location: staff.php');
  exit;
}
// Load edit
if (isset($_GET['edit'])) {
  $edit = db()->prepare("SELECT * FROM staff WHERE id=?");
  $edit->execute([(int)$_GET['edit']]);
  $edit = $edit->fetch();
}

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act  = $_POST['act'] ?? 'add';
  $eid  = (int)($_POST['eid'] ?? 0);
  $fn   = trim($_POST['full_name'] ?? '');
  $uname = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $role = in_array($_POST['role'] ?? '', ['admin', 'librarian']) ? $_POST['role'] : 'librarian';
  $st   = $_POST['status'] ?? 'active';
  $pw   = $_POST['password'] ?? '';

  if (!$fn)    $errors[] = 'Full name required.';
  if (!$uname) $errors[] = 'Username required.';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
  if ($act === 'add' && strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';

  if (!$errors) {
    if ($act === 'add') {
      $chk = db()->prepare("SELECT id FROM staff WHERE username=? OR email=?");
      $chk->execute([$uname, $email]);
      if ($chk->fetch()) $errors[] = 'Username or email already in use.';
    } else {
      $chk = db()->prepare("SELECT id FROM staff WHERE (username=? OR email=?) AND id!=?");
      $chk->execute([$uname, $email, $eid]);
      if ($chk->fetch()) $errors[] = 'Username or email already in use.';
    }
  }

  if (!$errors) {
    if ($act === 'add') {
      $hash = password_hash($pw, PASSWORD_BCRYPT);
      db()->prepare("INSERT INTO staff (username,password,full_name,email,phone,role,status) VALUES (?,?,?,?,?,?,?)")
        ->execute([$uname, $hash, $fn, $email, $phone, $role, $st]);
      flash('success', "Account created for <strong>$fn</strong>.");
    } else {
      if ($pw && strlen($pw) >= 6) {
        $hash = password_hash($pw, PASSWORD_BCRYPT);
        db()->prepare("UPDATE staff SET username=?,full_name=?,email=?,phone=?,role=?,status=?,password=? WHERE id=?")
          ->execute([$uname, $fn, $email, $phone, $role, $st, $hash, $eid]);
      } else {
        db()->prepare("UPDATE staff SET username=?,full_name=?,email=?,phone=?,role=?,status=? WHERE id=?")
          ->execute([$uname, $fn, $email, $phone, $role, $st, $eid]);
      }
      flash('success', 'Account updated.');
    }
    header('Location: staff.php');
    exit;
  }
  // Keep edit state on error
  if ($act === 'edit') {
    $edit = ['id' => $eid, 'full_name' => $fn, 'username' => $uname, 'email' => $email, 'phone' => $phone, 'role' => $role, 'status' => $st];
  }
}

$staffList = db()->query("SELECT * FROM staff ORDER BY role,full_name")->fetchAll();
$pending  = db()->query("SELECT * FROM staff WHERE status='inactive' ORDER BY created_at")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 16px;"><a href="/lms/index.php">Dashboard</a> › Staff</div>
    <div class="page-title" style="font-size: 22px;">Staff Management</div>
    <div class="page-sub" style="font-size: 14px;">Manage admin and librarian accounts</div>
  </div>
</div>

<!-- Pending approvals -->
<?php if ($pending): ?>
  <div class="pending-banner">
    <div style="display:flex;align-items:center;gap:8px;font-weight:600;color:var(--orange)">
      <i class="fas fa-user-clock"></i>
      <?= count($pending) ?> Pending Registration<?= count($pending) > 1 ? 's' : '' ?> — Awaiting Approval
    </div>
    <?php foreach ($pending as $pd): ?>
      <div class="pending-item">
        <div style="width:32px;height:32px;border-radius:50%;background:var(--orange);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.8rem;flex-shrink:0"><?= strtoupper(substr($pd['full_name'], 0, 1)) ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-weight:600;color:var(--navy);font-size:.88rem"><?= h($pd['full_name']) ?></div>
          <div style="font-size:.76rem;color:var(--muted)"><?= h($pd['username']) ?> · <?= h($pd['email']) ?> · Registered <?= date('d M Y H:i', strtotime($pd['created_at'])) ?></div>
        </div>
        <form method="POST" style="display:flex;gap:6px;align-items:center">
          <input type="hidden" name="act" value="edit">
          <input type="hidden" name="eid" value="<?= $pd['id'] ?>">
          <input type="hidden" name="full_name" value="<?= h($pd['full_name']) ?>">
          <input type="hidden" name="username" value="<?= h($pd['username']) ?>">
          <input type="hidden" name="email" value="<?= h($pd['email']) ?>">
          <input type="hidden" name="phone" value="<?= h($pd['phone']) ?>">
          <input type="hidden" name="status" value="active">
          <select name="role" class="form-control" style="width:120px;padding:5px 8px;font-size:.8rem">
            <option value="librarian">Librarian</option>
            <option value="admin">Admin</option>
          </select>
          <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Approve</button>
        </form>
        <a href="staff.php?del=<?= $pd['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Reject registration for '<?= addslashes($pd['full_name']) ?>'?">
          <i class="fas fa-times"></i> Reject
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($errors): ?>
  <div class="flash flash-error" style="margin-bottom:14px;border-radius:var(--radius)">
    <div><i class="fas fa-times-circle"></i>
      <ul style="margin:4px 0 0 18px"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
<?php endif; ?>

<div class="two-col">

  <!-- ADD / EDIT FORM -->
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size: 18px;"><i class="fas fa-<?= $edit ? 'user-edit' : 'user-plus' ?>"></i> <?= $edit ? 'Edit Account' : 'Add New Staff' ?></div>
      <?php if ($edit): ?><a href="staff.php" class="btn btn-ghost btn-sm" style="font-size: 14px;color:var(--red)"><i class="fas fa-times"></i> Cancel</a><?php endif; ?>
    </div>
    <div class="card-body">
      <form method="POST" class="form-grid">
        <input type="hidden" name="act" value="<?= $edit ? 'edit' : 'add' ?>">
        <?php if ($edit): ?><input type="hidden" name="eid" value="<?= $edit['id'] ?>"><?php endif; ?>

        <div class="form-row">
          <label class="form-label" style="font-size: 14px;">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?= h($edit['full_name'] ?? $_POST['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-grid fg2">
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Username <span class="req">*</span></label>
            <input type="text" name="username" class="form-control" value="<?= h($edit['username'] ?? $_POST['username'] ?? '') ?>" required>
          </div>
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Role</label>
            <select name="role" class="form-control">
              <option value="librarian" <?= (($edit['role'] ?? $_POST['role'] ?? 'librarian') === 'librarian') ? 'selected' : '' ?>>Librarian</option>
              <option value="admin" <?= (($edit['role'] ?? $_POST['role'] ?? '') === 'admin')    ? 'selected' : '' ?>>Administrator</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <label class="form-label" style="font-size: 14px;">Email <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= h($edit['email'] ?? $_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-grid fg2">
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= h($edit['phone'] ?? $_POST['phone'] ?? '') ?>">
          </div>
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Status</label>
            <select name="status" class="form-control">
              <option value="active" <?= (($edit['status'] ?? $_POST['status'] ?? 'active') === 'active')  ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= (($edit['status'] ?? $_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <label class="form-label" style="font-size: 14px;">Password <?= $edit ? '' : '<span class="req">*</span>' ?></label>
          <input type="password" name="password" class="form-control" placeholder="<?= $edit ? 'Leave blank to keep current' : 'Min. 6 characters' ?>">
        </div>
        <div>
          <button type="submit" class="btn btn-primary" style="font-size: 14px;"><i class="fas fa-<?= $edit ? 'save' : 'user-plus' ?>"></i> <?= $edit ? 'Save Changes' : 'Add Staff' ?></button>
        </div>
      </form>
    </div>
  </div>

  <!-- STAFF LIST -->
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size: 18px;"><i class="fas fa-users-cog"></i> Staff Accounts (<?= count($staffList) ?>)</div>
    </div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="font-size: 12px;">Name / Email</th>
            <th style="font-size: 12px;">Username</th>
            <th style="font-size: 12px;">Role</th>
            <th style="font-size: 12px;">Status</th>
            <th style="font-size: 12px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($staffList as $s): $isMe = $s['id'] == (int)$_SESSION['uid']; ?>
            <tr style="<?= $isMe ? 'background:#fffbeb' : '' ?>">
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <div style="width:30px;height:30px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.88rem;font-weight:700;flex-shrink:0"><?= strtoupper(substr($s['full_name'], 0, 1)) ?></div>
                  <div>
                    <strong style="font-size:.88rem"><?= h($s['full_name']) ?></strong>
                    <?php if ($isMe): ?><span class="badge bo" style="font-size:.88rem;">You</span><?php endif; ?>
                    <br><small style="color:var(--muted);font-size:.78rem"><?= h($s['email']) ?></small>
                  </div>
                </div>
              </td>
              <td><code style="font-size:.78rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;margin-right:1px"><?= h($s['username']) ?></code></td>
              <td ><span style="font-size:.65rem;" class="badge <?= $s['role'] === 'admin' ? 'bo' : 'bb' ?>"><i class="fas fa-<?= $s['role'] === 'admin' ? 'crown' : 'book' ?>"></i> <?= ucfirst($s['role']) ?></span></td>
              <td><span style="font-size:.65rem;" class="badge <?= $s['status'] === 'active' ? 'bg' : 'bs' ?>"><?= ucfirst($s['status']) ?></span></td>
              <td>
                <a href="staff.php?edit=<?= $s['id'] ?>" class="btn btn-ghost btn-sm btn-ico" title="Edit"><i class="fas fa-edit"></i></a>
                <?php if (!$isMe): ?>
                  <a href="staff.php?toggle=<?= $s['id'] ?>" class="btn btn-ghost btn-sm btn-ico" title="Toggle"><i class="fas fa-toggle-<?= $s['status'] === 'active' ? 'on' : 'off' ?>"></i></a>
                  <a href="staff.php?del=<?= $s['id'] ?>" class="btn btn-danger btn-sm btn-ico" title="Delete" data-confirm="Delete '<?= addslashes($s['full_name']) ?>'?"><i class="fas fa-trash"></i></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>