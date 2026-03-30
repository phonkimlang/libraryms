<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Add Student';
$p = 'addstu';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fn  = trim($_POST['full_name'] ?? '');
  $em  = trim($_POST['email'] ?? '');
  $ph  = trim($_POST['phone'] ?? '');
  $cl  = trim($_POST['class'] ?? '');
  $dept = trim($_POST['department'] ?? '');
  $st  = $_POST['status'] ?? 'active';
  if (!$fn) $errors[] = 'Full name is required.';
  if ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
  if (!$errors) {
    $sid = nextStudentID();
    db()->prepare("INSERT INTO students (student_id,full_name,email,phone,class,department,status) VALUES (?,?,?,?,?,?,?)")
      ->execute([$sid, $fn, $em, $ph, $cl, $dept, $st]);
    flash('success', "Student added. ID: <strong>$sid</strong>");
    header('Location: students.php');
    exit;
  }
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 18px;"><a href="/lms/index.php">Dashboard</a> › <a href="students.php">Students</a> › Add</div>
    
  </div>
  <a href="students.php" class="btn btn-ghost btn-sm" style="font-size: 16px;color:red;"><i class="fas fa-arrow-left" ></i> Back</a>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" style="margin-bottom:14px;border-radius:var(--radius)">
    <div><i class="fas fa-times-circle"></i>
      <ul style="margin:4px 0 0 18px"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
<?php endif; ?>

<div style="max-width:600px">
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size:18px"><i class="fas fa-user-graduate" ></i> Student Info</div>
    </div>
    <div class="card-body">
      <form method="POST" class="form-grid">
        <div class="form-row"><label class="form-label"  style="font-size: 14px;">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?= h($_POST['full_name'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-grid fg2">
          <div class="form-row"><label class="form-label"  style="font-size: 14px;">Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="form-row"><label class="form-label"  style="font-size: 14px;">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= h($_POST['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="form-grid fg2">
          <div class="form-row"><label class="form-label"  style="font-size: 14px;">Year</label>
            <select name="class" class="form-control" style="max-width:400px">
              <option value="">-- Select Year --</option>
              <option value="year1" <?= ($_POST['class'] ?? '') === 'year1' ? 'selected' : '' ?>>Year 1</option>
              <option value="year2" <?= ($_POST['class'] ?? '') === 'year2' ? 'selected' : '' ?>>Year 2</option>
              <option value="year3" <?= ($_POST['class'] ?? '') === 'year3' ? 'selected' : '' ?>>Year 3</option>
              <option value="year4" <?= ($_POST['class'] ?? '') === 'year4' ? 'selected' : '' ?>>Year 4</option>
            </select>
          </div>

          <div class="form-row"><label class="form-label"  style="font-size: 14px;">Department</label>
            <select name="department" class="form-control" style="max-width:400px">
              <option value="">-- Select Department --</option>
              <option value="cs" <?= ($_POST['department'] ?? '') === 'cs' ? 'selected' : '' ?>>Computer Science</option>
              <option value="ce" <?= ($_POST['department'] ?? '') === 'ce' ? 'selected' : '' ?>>Civil Engineering</option>
              <option value="arch" <?= ($_POST['department'] ?? '') === 'arch' ? 'selected' : '' ?>>Architecture</option>
              <option value="ee" <?= ($_POST['department'] ?? '') === 'ee' ? 'selected' : '' ?>>Electrical Engineering</option>
              <option value="me" <?= ($_POST['department'] ?? '') === 'me' ? 'selected' : '' ?>>Mechanical Engineering</option>
              <option value="ele" <?= ($_POST['department'] ?? '') === 'ele' ? 'selected' : '' ?>>Electricity Engineering</option>
              <option value="mom" <?= ($_POST['department'] ?? '') === 'mom' ? 'selected' : '' ?>>Mechanic of Motobile</option>
              <option value="gm" <?= ($_POST['department'] ?? '') === 'gm' ? 'selected' : '' ?>>General Mechanical</option>
              <option value="foundation" <?= ($_POST['department'] ?? '') === 'foundation' ? 'selected' : '' ?>>Foundation Year</option>
              <option value="tourism" <?= ($_POST['department'] ?? '') === 'tourism' ? 'selected' : '' ?>>Tourism And Hospitality</option>

            </select>
          </div>
        </div>

        <div class="form-row"><label class="form-label"  style="font-size: 14px;">Status</label>
          <select name="status" class="form-control" style="max-width:180px">
            <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="flash flash-info" style="border-radius:var(--radius);font-size:.78rem">
          <i class="fas fa-info-circle"></i><span>Student ID will be auto-generated (e.g. STD-0005). Students do not log in.</span>
        </div>
        <div style="display:flex;gap:10px">
          <button type="submit" class="btn btn-primary" style="font-size:14px"><i class="fas fa-user-plus"></i> Add Student</button>
          <a href="students.php" class="btn btn-ghost" style="font-size: 14px;">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>