<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Students';
$p = 'students';

if (isset($_GET['toggle'])) {
  $id = (int)$_GET['toggle'];
  db()->prepare("UPDATE students SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
  flash('success', 'Status updated.');
  header('Location: students.php');
  exit;
}
if (isAdmin() && isset($_GET['del'])) {
  $id = (int)$_GET['del'];
  $act = db()->prepare("SELECT COUNT(*) FROM borrow_records WHERE student_id=? AND status IN ('borrowed','overdue')");
  $act->execute([$id]);
  if ($act->fetchColumn()) flash('error', 'Cannot delete: student has active borrows.');
  else {
    db()->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
    flash('success', 'Student deleted.');
  }
  header('Location: students.php');
  exit;
}

$q = trim($_GET['q'] ?? '');
$dept = trim($_GET['dept'] ?? '');
$st = trim($_GET['st'] ?? '');
$w = [];
$params = [];
if ($q) {
  $w[] = "(s.full_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)";
  $params = array_merge($params, ["%$q%", "%$q%", "%$q%"]);
}
if ($dept) {
  $w[] = "s.department=?";
  $params[] = $dept;
}
if ($st) {
  $w[] = "s.status=?";
  $params[] = $st;
}
$ws = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$students = db()->prepare("SELECT s.*,(SELECT COUNT(*) FROM borrow_records WHERE student_id=s.id AND status IN ('borrowed','overdue')) ab,(SELECT COUNT(*) FROM borrow_records WHERE student_id=s.id) tb FROM students s $ws ORDER BY s.full_name");
$students->execute($params);
$students = $students->fetchAll();
$depts = db()->query("SELECT DISTINCT department FROM students WHERE department!='' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size:16px;"><a href="/lms/index.php">Dashboard</a> › Students</div>
    <div class="page-sub" style="font-size: 14px;"><?= count($students) ?> student(s)</div>
  </div>
  <a href="/lms/pages/add-student.php" class="btn btn-primary btn-sm" style="font-size: 14px;"><i class="fas fa-user-plus"></i> Add Student</a>
</div>

<div class="card" style="margin-bottom:14px">
  <div class="card-body" style="padding:11px 16px">
    <form method="GET" class="sbar">
      <div class="sbar-input"><i class="fas fa-search"></i>
        <input type="text" name="q" class="form-control" style="font-size: 14px;" placeholder="Search name, ID or email…" value="<?= h($q) ?>">
      </div>
      <?php if ($depts): ?>
        <select name="dept" class="form-control" style="width:160px; font-size: 14px;">
          <option value="">All Departments</option>
          <?php foreach ($depts as $d): ?><option value="<?= h($d) ?>" <?= $dept === $d ? 'selected' : '' ?>><?= h($d) ?></option><?php endforeach; ?>
        </select>
      <?php endif; ?>
      <select name="st" class="form-control" style="width:130px; font-size: 14px;">
        <option value="">All Status</option>
        <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        <option value="suspended" <?= $st === 'suspended' ? 'selected' : '' ?>>Suspended</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm" style="font-size: 14px;"><i class="fas fa-filter"></i> Filter</button>
      <?php if ($q || $dept || $st): ?><a href="students.php" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table class="tbl" style="font-size:12px">
      <thead>
        <tr>
          <th>Student ID</th>
          <th>Name</th>
          <th>Class</th>
          <th>Department</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Active</th>
          <th>Total</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($students): foreach ($students as $s):
            $bmap = ['active' => 'bg', 'inactive' => 'bs', 'suspended' => 'br'];
            $badge = $bmap[$s['status']] ?? 'bs'; ?>
            <tr>
              <td><code style="font-size:14px;background:#f1f5f9;padding:1px 5px;border-radius:3px"><?= h($s['student_id']) ?></code></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;font-size:14px">
                  <div style="width:30px;height:30px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($s['full_name'], 0, 1)) ?></div>
                  <strong><?= h($s['full_name']) ?></strong>
                </div>
              </td>
              <td style="font-size: 14px;"><?= h($s['class'] ?? '—') ?></td>
              <td><span class="badge bb" style="font-size: 13px;"><?= h($s['department'] ?? '—') ?></span></td>
              <td style="font-size:14px"><?= h($s['email'] ?? '—') ?></td>
              <td style="font-size:14px"><?= h($s['phone'] ?? '—') ?></td>
              <td style="text-align:center;font-size:14px;font-weight:700;color:<?= $s['ab'] > 0 ? 'var(--green)' : 'var(--muted)' ?>"><?= $s['ab'] ?></td>
              <td style="text-align:center;font-size:14px"><?= $s['tb'] ?></td>
              <td style="font-size: 14px;"><span class="badge <?= $badge ?>"><?= ucfirst($s['status']) ?></span></td>
              <td style="gap:10px; font-size:40px;display:flex;">
                <a href="edit-student.php?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm btn-ico" style="font-size: 16px;" title="Edit"><i class="fas fa-edit"></i></a>
                <a href="students.php?toggle=<?= $s['id'] ?>" class="btn btn-ghost btn-sm btn-ico" style="font-size: 16px;" title="Toggle"><i class="fas fa-toggle-<?= $s['status'] === 'active' ? 'on' : 'off' ?>"></i></a>
                <?php if (isAdmin()): ?>
                  <a href="students.php?del=<?= $s['id'] ?>" class="btn btn-danger btn-sm btn-ico" style="font-size: 16px;" title="Delete" data-confirm="Delete '<?= addslashes($s['full_name']) ?>'?"><i class="fas fa-trash"></i></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach;
        else: ?>
          <tr>
            <td colspan="10">
              <div class="empty"><i class="fas fa-user-graduate"></i>
                <h3>No students found</h3><a href="add-student.php" class="btn btn-primary btn-sm" style="margin-top:10px">Add First Student</a>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>