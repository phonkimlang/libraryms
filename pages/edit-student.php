<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Student';
$p = 'students';
$errors = [];
$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare("SELECT * FROM students WHERE id=?");
$s->execute([$id]);
$s = $s->fetch();
if (!$s) {
  flash('error', 'Not found.');
  header('Location: students.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fn  = trim($_POST['full_name'] ?? '');
  $em  = trim($_POST['email'] ?? '');
  $ph  = trim($_POST['phone'] ?? '');
  $cl  = trim($_POST['class'] ?? '');
  $dept = trim($_POST['department'] ?? '');
  $addr = trim($_POST['address'] ?? '');
  $st  = $_POST['status'] ?? 'active';
  if (!$fn) $errors[] = 'Full name is required.';
  if ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
  if (!$errors) {
    db()->prepare("UPDATE students SET full_name=?,email=?,phone=?,class=?,department=?,address=?,status=? WHERE id=?")
      ->execute([$fn, $em, $ph, $cl, $dept, $addr, $st, $id]);
    flash('success', 'Student updated.');
    header('Location: students.php');
    exit;
  }
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 18px;"><a href="/lms/index.php">Dashboard</a> › <a href="students.php">Students</a> › Edit</div>
  </div>
  <a href="students.php" class="btn btn-ghost btn-sm" style="font-size: 16px;color:var(--red)"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" style="margin-bottom:14px;border-radius:var(--radius);font-size:18px">
    <div><i class="fas fa-times-circle"></i>
      <ul style="margin:4px 0 0 18px"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
<?php endif; ?>

<div style="max-width:600px">
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size: 18px;"><i class="fas fa-user-edit"></i> Edit Info</div>
    </div>
    <div class="card-body">
      <form method="POST" class="form-grid">
        <div class="form-row"><label class="form-label" style="font-size: 14px;">Student ID</label>
          <input type="text" class="form-control" value="<?= h($s['student_id']) ?>" disabled style="background:#f8fafc;color:var(--muted)">
          <div class="form-hint">Cannot be changed.</div>
        </div>
        <div class="form-row"><label class="form-label" style="font-size: 14px;">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?= h($_POST['full_name'] ?? $s['full_name']) ?>" required>
        </div>
        <div class="form-grid fg2">
          <div class="form-row"><label class="form-label" style="font-size: 14px;">Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($_POST['email'] ?? $s['email']) ?>">
          </div>
          <div class="form-row"><label class="form-label" style="font-size: 14px;">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= h($_POST['phone'] ?? $s['phone']) ?>">
          </div>
        </div>
        <div class="form-grid fg2">
          <div class="form-row"><label class="form-label" style="font-size: 14px;">Year</label>
            <select name="class" class="form-control" style="max-width:400px">
              <option value="">-- Select Year --</option>
              <option value="year1" <?= ($_POST['class'] ?? '') === 'year1' ? 'selected' : '' ?>>Year 1</option>
              <option value="year2" <?= ($_POST['class'] ?? '') === 'year2' ? 'selected' : '' ?>>Year 2</option>
              <option value="year3" <?= ($_POST['class'] ?? '') === 'year3' ? 'selected' : '' ?>>Year 3</option>
              <option value="year4" <?= ($_POST['class'] ?? '') === 'year4' ? 'selected' : '' ?>>Year 4</option>
            </select>
          </div>

          <div class="form-row"><label class="form-label" style="font-size: 14px;">Department</label>
            <select name="department" class="form-control" style="max-width:400px">
              <option value="">-- Select Department --</option>
              <option value="cs" <?= ($_POST['department'] ?? '') === 'cs' ? 'selected' : '' ?>>Computer Science</option>
              <option value="ce" <?= ($_POST['department'] ?? '') === 'ce' ? 'selected' : '' ?>>Civil Engineering</option>
              <option value="arch" <?= ($_POST['department'] ?? '') === 'arch' ? 'selected' : '' ?>>Architecture</option>
              <option value="ee" <?= ($_POST['department'] ?? '') === 'ee' ? 'selected' : '' ?>>Electrical Engineering</option>
              <option value="me" <?= ($_POST['department'] ?? '') === 'me' ? 'selected' : '' ?>>Mechanical Engineering</option>
              <option value="ee" <?= ($_POST['department'] ?? '') === 'ee' ? 'selected' : '' ?>>Electricity Engineering</option>
              <option value="mom" <?= ($_POST['department'] ?? '') === 'mom' ? 'selected' : '' ?>>Mechanic of Motobile</option>
              <option value="ce" <?= ($_POST['department'] ?? '') === 'ce' ? 'selected' : '' ?>>General Mechanical</option>
              <option value="foundation" <?= ($_POST['department'] ?? '') === 'foundation' ? 'selected' : '' ?>>Foundation Year</option>
              <option value="tourism" <?= ($_POST['department'] ?? '') === 'tourism' ? 'selected' : '' ?>>Tourism And Hospitality</option>

            </select>
          </div>
        </div>
        
        <div class="form-row"><label class="form-label" style="font-size: 14px;">Status</label>
          <select name="status" class="form-control" style="max-width:180px">
            <option value="active" <?= (($_POST['status'] ?? $s['status']) === 'active')   ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= (($_POST['status'] ?? $s['status']) === 'inactive') ? 'selected' : '' ?>>Inactive</option>
            <option value="suspended" <?= (($_POST['status'] ?? $s['status']) === 'suspended') ? 'selected' : '' ?>>Suspended</option>
          </select>
        </div>
        <div style="display:flex;gap:10px">
          <button type="submit" class="btn btn-primary"style="font-size: 14px;"><i class="fas fa-save"></i> Save</button>
          <a href="students.php" class="btn btn-ghost" style="font-size: 14px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>