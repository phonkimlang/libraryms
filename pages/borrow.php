<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Borrow / Return';
$p = 'borrow';
$errors = [];

// BORROW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'borrow') {
  $sid  = (int)$_POST['student_id'];
  $bid  = (int)$_POST['book_id'];
  $bdate = $_POST['borrow_date'] ?? date('Y-m-d');
  $ddate = $_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'));
  $notes = h($_POST['notes'] ?? '');

  if (!$sid) $errors[] = 'Select a student.';
  if (!$bid) $errors[] = 'Select a book.';

  if (!$errors) {
    $bk = db()->prepare("SELECT * FROM books WHERE id=?");
    $bk->execute([$bid]);
    $bk = $bk->fetch();
    if (!$bk || $bk['available_copies'] < 1) {
      $errors[] = 'Book not available.';
    } else {
      $cnt = db()->prepare("SELECT COUNT(*) FROM borrow_records WHERE student_id=? AND status IN ('borrowed','overdue')");
      $cnt->execute([$sid]);
      if ($cnt->fetchColumn() >= MAX_BORROW) $errors[] = 'Student has reached the max borrow limit (' . MAX_BORROW . ' books).';
      $dup = db()->prepare("SELECT id FROM borrow_records WHERE student_id=? AND book_id=? AND status IN ('borrowed','overdue')");
      $dup->execute([$sid, $bid]);
      if ($dup->fetch()) $errors[] = 'Student already has this book borrowed.';
    }
  }

  if (!$errors) {
    $code = nextBorrowCode();
    db()->prepare("INSERT INTO borrow_records (borrow_code,student_id,book_id,borrow_date,due_date,status,notes,staff_id) VALUES (?,?,?,?,?,'borrowed',?,?)")
      ->execute([$code, $sid, $bid, $bdate, $ddate, $notes, $_SESSION['uid']]);
    db()->prepare("UPDATE books SET available_copies=available_copies-1 WHERE id=?")->execute([$bid]);
    flash('success', "Book issued! Code: <strong>$code</strong>");
    header('Location: borrow.php');
    exit;
  }
}

// RETURN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
  $rid = (int)$_POST['record_id'];
  $rdate = $_POST['return_date'] ?? date('Y-m-d');
  $rec = db()->prepare("SELECT * FROM borrow_records WHERE id=?");
  $rec->execute([$rid]);
  $rec = $rec->fetch();
  if (!$rec) {
    flash('error', 'Record not found.');
  } elseif ($rec['status'] === 'returned') {
    flash('error', 'Already returned.');
  } else {
    $fine = calcFine($rec['due_date'], $rdate);
    db()->prepare("UPDATE borrow_records SET status='returned',return_date=? WHERE id=?")->execute([$rdate, $rid]);
    db()->prepare("UPDATE books SET available_copies=available_copies+1 WHERE id=?")->execute([$rec['book_id']]);
    $msg = 'Book returned.';
    if ($fine > 0) $msg .= " Fine: <strong>\$" . number_format($fine, 2) . "</strong>";
    flash('success', $msg);
  }
  header('Location: borrow.php');
  exit;
}

$books   = db()->query("SELECT * FROM books WHERE available_copies>0 ORDER BY title")->fetchAll();
$students = db()->query("SELECT * FROM students WHERE status='active' ORDER BY full_name")->fetchAll();
$active  = db()->query("SELECT br.*,s.full_name sname,s.student_id sid,b.title btitle,b.cover_image FROM borrow_records br JOIN students s ON br.student_id=s.id JOIN books b ON br.book_id=b.id WHERE br.status IN ('borrowed','overdue') ORDER BY br.due_date ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 16px;"><a href="/lms/index.php">Dashboard</a> › Borrow / Return</div>
    
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" style="margin-bottom:14px;border-radius:var(--radius)">
    <div><i class="fas fa-times-circle"></i>
      <ul style="margin:4px 0 0 18px;font-size:.82rem;line-height:1.8">
        <?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="two-col" style="margin-bottom:18px">

  <!-- BORROW FORM -->
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size: 18px;"><i class="fas fa-hand-holding-heart"></i> Issue Book to Student</div>
    </div>
    <div class="card-body">
      <form method="POST" class="form-grid">
        <input type="hidden" name="action" value="borrow">
        <div class="form-row">
          <label class="form-label" style="font-size: 14px;">Student <span class="req">*</span></label>
          <select name="student_id" class="form-control" required>
            <option value="">— Select Student —</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= $s['id'] ?>"><?= h($s['full_name']) ?> (<?= h($s['student_id']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label class="form-label" style="font-size:14px;">Book <span class="req">*</span></label>
          <select name="book_id" class="form-control" required>
            <option value="">— Select Available Book —</option>
            <?php foreach ($books as $b): ?>
              <option value="<?= $b['id'] ?>"><?= h($b['title']) ?> — <?= h($b['author']) ?> (<?= $b['available_copies'] ?> left)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-grid fg2">
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Borrow Date</label>
            <input type="date" name="borrow_date" id="borrow_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-row">
            <label class="form-label" style="font-size:14px;">Due Date</label>
            <input type="date" name="due_date" id="due_date" class="form-control">
          </div>
        </div>
        <div class="form-row">
          <label class="form-label" style="font-size:14px;">Notes</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Optional…"></textarea>
        </div>
        <div>
          <button type="submit" class="btn btn-primary" style="font-size: 14px;"><i class="fas fa-hand-holding-heart"></i> Issue Book</button>
        </div>
      </form>
    </div>
  </div>

  <!-- RETURN FORM -->
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size:18px;"><i class="fas fa-undo"></i> Process Return</div>
    </div>
    <div class="card-body">
      <?php if ($active): ?>
        <form method="POST" class="form-grid">
          <input type="hidden" name="action" value="return">
          <div class="form-row">
            <label class="form-label" style="font-size:14px;">Borrow Record <span class="req">*</span></label>
            <select name="record_id" class="form-control" required>
              <option value="">— Select Record —</option>
              <?php foreach ($active as $r):
                $fine = calcFine($r['due_date']); ?>
                <option value="<?= $r['id'] ?>">
                  <?= h($r['sname']) ?> — "<?= h($r['btitle']) ?>"
                  (Due: <?= date('d M Y', strtotime($r['due_date'])) ?>)
                  <?= $r['status'] === 'overdue' ? ' ⚠ OVERDUE' . ($fine > 0 ? ' $' . number_format($fine, 2) : '') : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label class="form-label" style="font-size: 14px;">Return Date</label>
            <input type="date" name="return_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div>
            <button type="submit" class="btn btn-success" style="font-size: 14px;"><i class="fas fa-undo"></i> Process Return</button>
         
        </form>
      <?php else: ?>
        <div class="empty" style="padding:28px;font-size:14px;">
          <i class="fas fa-check-circle" style="color:var(--green)"></i>
          <h3>No Active Borrows</h3>
          <p>All books are returned.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Active borrows table -->
<?php if ($active): ?>
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size:18px;"><i class="fas fa-list"></i> Currently Borrowed (<?= count($active) ?>)</div>
      <a href="/lms/pages/records.php" style="color:var(--red);font-size:16px;">Full Register</a>
    </div>
    <div class="tbl-container">
      <table class="tbl"  style="font-size: 15px;">
        <thead >
          <tr>
            <th style="font-size: 14px;">Cover</th>
            <th style="font-size: 14px;">Code</th>
            <th style="font-size: 14px;">Student</th>
            <th style="font-size: 14px;">Book</th>
            <th style="font-size: 14px;">Borrow Date</th>
            <th style="font-size: 14px;">Due Date</th>
            <th style="font-size: 14px;">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($active as $r):
            $fine = calcFine($r['due_date']);
            $cu = coverUrl($r['cover_image']); ?>
            <tr>
              <td>
                <?php if ($cu): ?>
                  <img src="<?= $cu ?>" style="width:40px;height:38px;object-fit:cover;border-radius:3px;border:1px solid var(--border)">
                <?php else: ?>
                  <div style="width:40px;height:38px;background:#f1f5f9;border-radius:3px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center"><i class="fas fa-book" style="color:#cbd5e1;font-size:.65rem"></i></div>
                <?php endif; ?>
              </td>
              <td><code style="font-size:.76rem;background:#f1f5f9;padding:1px 5px;border-radius:3px"><?= h($r['borrow_code']) ?></code></td>
              <td><strong><?= h($r['sname']) ?></strong><br><small style="color:var(--muted)"><?= h($r['sid']) ?></small></td>
              <td><?= h($r['btitle']) ?></td>
              <td><?= date('d M Y', strtotime($r['borrow_date'])) ?></td>
              <td><?= date('d M Y', strtotime($r['due_date'])) ?></td>
              <td>
                <?php if ($r['status'] === 'overdue'): ?>
                  <span class="badge br"><span class="dot"></span>Overdue</span>
                <?php else: ?>
                  <span class="badge bg"  style="font-size: 14px;"><i class="fas fa-check"></i> Borrowed</span>
                <?php endif; ?>
              </td>
              
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>