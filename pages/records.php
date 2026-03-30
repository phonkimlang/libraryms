<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
markOverdue();
$pageTitle = 'Borrow Register';
$p = 'records';

$q   = trim($_GET['q'] ?? '');
$st  = trim($_GET['st'] ?? '');
$from = trim($_GET['from'] ?? '');
$to  = trim($_GET['to'] ?? '');
$dept = trim($_GET['dept'] ?? '');

$w = [];
$params = [];
if ($q) {
  $w[] = "(b.title LIKE ? OR s.full_name LIKE ? OR br.borrow_code LIKE ? OR s.student_id LIKE ?)";
  $params = array_merge($params, ["%$q%", "%$q%", "%$q%", "%$q%"]);
}
if ($st) {
  $w[] = "br.status=?";
  $params[] = $st;
}
if ($from) {
  $w[] = "br.borrow_date>=?";
  $params[] = $from;
}
if ($to) {
  $w[] = "br.borrow_date<=?";
  $params[] = $to;
}
if ($dept) {
  $w[] = "s.department=?";
  $params[] = $dept;
}
$ws = $w ? 'WHERE ' . implode(' AND ', $w) : '';

$records = db()->prepare(
  "SELECT br.*,s.full_name sname,s.student_id sid,s.department dept,
            b.title btitle,b.author bauthor,b.cover_image,
            st.full_name staff_name
     FROM borrow_records br
     JOIN students s ON br.student_id=s.id
     JOIN books b ON br.book_id=b.id
     LEFT JOIN staff st ON br.staff_id=st.id
     $ws ORDER BY br.created_at DESC"
);
$records->execute($params);
$records = $records->fetchAll();

$total   = count($records);
$borrowed = count(array_filter($records, fn($r) => $r['status'] === 'borrowed'));
$returned = count(array_filter($records, fn($r) => $r['status'] === 'returned'));
$overdue = count(array_filter($records, fn($r) => $r['status'] === 'overdue'));

$depts = db()->query("SELECT DISTINCT department FROM students WHERE department!='' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 14px;"><a href="/lms/index.php">Dashboard</a> › Borrow Register</div>
    <div class="page-sub" style="font-size: 12px;">Complete borrowing history</div>
  </div>
</div>

<!-- Mini stats -->
<div style="display:flex;gap:30px;flex-wrap:wrap;margin-bottom:19px;font-size:120px">
  <?php
  $ms = [['Total', $total ,'fa-solid fa-list-check fa-2xl', 'var(--text)'], ['Borrowed', $borrowed, 'fas fa-book-open', 'var(--green)'], ['Returned', $returned, 'fas fa-undo', 'var(--primary)'], ['Overdue', $overdue, 'fas fa-exclamation-circle', 'var(--red)']];
  foreach ($ms as $m): ?>
    <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:10px 16px;display:flex;align-items:center;gap:10px;flex:1;min-width:120px">
      <i class="<?= $m[2] ?>" style="color:<?= $m[3] ?>;font-size:25px"></i>
      <div>
        <div style="font-weight:700;color:var(--navy);font-size:2.05rem"><?= $m[1] ?></div>
        <div style="font-size:14px;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;font-weight:600"><?= $m[0] ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:14px">
  <div class="card-body" style="padding:11px 16px">
    <form method="GET" class="sbar" style="flex-wrap:wrap">
      <div class="sbar-input" style="flex:2;min-width:160px"><i class="fas fa-search"></i>
        <input type="text" name="q" class="form-control" placeholder="Code, student, book…" value="<?= h($q) ?>">
      </div>
      <select name="st" class="form-control" style="width:130px">
        <option value="">All Status</option>
        <option value="borrowed" <?= $st === 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
        <option value="returned" <?= $st === 'returned' ? 'selected' : '' ?>>Returned</option>
        <option value="overdue" <?= $st === 'overdue' ? 'selected' : '' ?>>Overdue</option>
      </select>
     
      <input type="date" name="from" class="form-control" style="width:140px" value="<?= h($from) ?>" title="From">
      <input type="date" name="to" class="form-control" style="width:140px" value="<?= h($to) ?>" title="To">
      <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
      <?php if ($q || $st || $from || $to || $dept): ?><a href="records.php" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Cover</th>
          <th>Code</th>
          <th>Student</th>
          <th>Dept</th>
          <th>Book</th>
          <th>Borrowed</th>
          <th>Due</th>
          <th>Returned</th>
          <th>Status</th>
          <th>Staff</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($records): foreach ($records as $r):
            $cu = coverUrl($r['cover_image']);
            $bmap = ['borrowed' => ['bg', 'check', 'Borrowed'], 'returned' => ['bs', 'undo', 'Returned'], 'overdue' => ['br', '', 'Overdue']];
            $b = $bmap[$r['status']] ?? ['bs', 'circle', ucfirst($r['status'])]; ?>
            <tr>
              <td>
                <?php if ($cu): ?>
                  <img src="<?= $cu ?>" style="width:50px;height:60px;object-fit:cover;border-radius:3px;border:1px solid var(--border)">
                <?php else: ?>
                  <div style="width:50px;height:60px;background:#f1f5f9;border-radius:3px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center"><i class="fas fa-book" style="color:#cbd5e1;font-size:.6rem"></i></div>
                <?php endif; ?>
              </td>
              <td><code style="font-size:.95rem;background:#f1f5f9;padding:1px 5px;border-radius:3px"><?= h($r['borrow_code']) ?></code></td>
              <td><strong><?= h($r['sname']) ?></strong><br><small style="color:var(--muted) "><?= h($r['sid']) ?></small></td>
              <td ><?= $r['dept'] ? '<span class="badge bb" style="font-size:12px;" > ' . h($r['dept']) . '</span>' : '—' ?></td>
              <td><strong><?= h($r['btitle']) ?></strong><br><small style="color:var(--muted); font-size:12px;"><?= h($r['bauthor']) ?></small></td>
              <td style="white-space:nowrap;font-size:13px"><?= date('d M Y', strtotime($r['borrow_date'])) ?></td>
              <td style="white-space:nowrap;font-size:13px"><?= date('d M Y', strtotime($r['due_date'])) ?></td>
              <td style="white-space:nowrap;font-size:13px"><?= $r['return_date'] ? date('d M Y', strtotime($r['return_date'])) : '<span style="color:var(--muted)">—</span>' ?></td>
              <td>
                <span class="badge <?= $b[0] ?>" style="font-size: 12px;">
                  <?php if ($r['status'] === 'overdue'): ?><span class="dot"></span>
                  <?php elseif ($b[1]): ?><i class="fas fa-<?= $b[1] ?>"></i>
                  <?php endif; ?>
                  <?= $b[2] ?>
                </span>
              </td>
             
              <td style="font-size:12px;color:var(--muted)"><?= h($r['staff_name'] ?? '—') ?></td>
            </tr>
          <?php endforeach;
        else: ?>
          <tr>
            <td colspan="11">
              <div class="empty"><i class="fas fa-clipboard-list"></i>
                <h3>No records found</h3>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>