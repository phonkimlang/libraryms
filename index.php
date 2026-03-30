<?php
require_once __DIR__.'/includes/auth.php';
requireLogin(); markOverdue();
$pageTitle='Dashboard'; $p='dash';

$d=db();
$totBooks   =$d->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totStudents=$d->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$borrowed   =$d->query("SELECT COUNT(*) FROM borrow_records WHERE status='borrowed'")->fetchColumn();
$overdue    =$d->query("SELECT COUNT(*) FROM borrow_records WHERE status='overdue'")->fetchColumn();
$returned   =$d->query("SELECT COUNT(*) FROM borrow_records WHERE status='returned'")->fetchColumn();
$available  =$d->query("SELECT COUNT(*) FROM books WHERE available_copies>0")->fetchColumn();

$recent=$d->query("SELECT br.*,s.full_name sname,b.title btitle FROM borrow_records br JOIN students s ON br.student_id=s.id JOIN books b ON br.book_id=b.id ORDER BY br.created_at DESC LIMIT 8")->fetchAll();
$outOfStock=$d->query("SELECT * FROM books WHERE available_copies=0 LIMIT 6")->fetchAll();

require_once __DIR__.'/includes/header.php';
?>

<div class="page-head">
  <div>
   
    <div class="page-sub" style="font-size: 14px;">Welcome back, <?= h($_SESSION['full_name']) ?></div>
  </div>
  <div style="display:flex;gap:20px;">
    <a href="/lms/pages/add-student.php" class="btn btn-ghost btn-sm" style="font-size: 14px;"><i class="fas fa-user-plus"></i> Add Student</a>
    <?php if(isAdmin()): ?><a href="/lms/pages/add-book.php" class="btn btn-primary btn-sm" style="font-size: 12px;"><i class="fas fa-plus"></i> Add Book</a><?php endif; ?>
  </div>
</div>

<div class="stats" style="display:flex;gap:18px;height:80px;">
  <div class="stat"><div class="stat-icon si-blue"><i class="fas fa-book"></i></div><div><div class="stat-val"><?= $totBooks ?></div><div class="stat-lbl" style="font-size: 14px;">Total Books</div></div></div>
  <div class="stat"><div class="stat-icon si-blue"><i class="fas fa-user-graduate"></i></div><div><div class="stat-val"><?= $totStudents ?></div><div class="stat-lbl" style="font-size: 14px;">Students</div></div></div>
  <div class="stat"><div class="stat-icon si-green"><i class="fas fa-hand-holding-heart"></i></div><div><div class="stat-val"><?= $borrowed ?></div><div class="stat-lbl" style="font-size: 14px;">Borrowed</div></div></div>
  <div class="stat"><div class="stat-icon si-red"><i class="fas fa-exclamation-circle"></i></div><div><div class="stat-val"><?= $overdue ?></div><div class="stat-lbl" style="font-size: 14px;">Overdue</div></div></div>
  <div class="stat"><div class="stat-icon si-green"><i class="fas fa-check-circle"></i></div><div><div class="stat-val"><?= $available ?></div><div class="stat-lbl" style="font-size: 14px;">Available</div></div></div>
  <div class="stat"><div class="stat-icon si-gray"><i class="fas fa-undo"></i></div><div><div class="stat-val"><?= $returned ?></div><div class="stat-lbl" style="font-size: 14px;">Returned</div></div></div>
</div>

<div class="two-col">
  <!-- Recent Activity -->
  <div class="card" >
    <div class="card-head">
      <div class="card-title" style="font-size: 16px;"><i class="fas fa-clock"></i> Recent Activity</div>
      <a href="/lms/pages/records.php" class="btn btn-ghost btn-sm" style="font-size: 14px;">View All</a>
    </div>
    <div class="card-body" style="padding:0 18px">
      <?php if($recent): foreach($recent as $r): ?>
      <div class="act-item" style="height:60px;">
        <div class="act-ico  <?= $r['status']==='returned'?'bs':($r['status']==='overdue'?'br':'bg') ?>">
          <i class="fas fa-<?= $r['status']==='returned'?'undo':($r['status']==='overdue'?'exclamation':'book') ?>"></i>
        </div>
        <div class="act-text" style="font-size: 14px;">
          <strong><?= h($r['sname']) ?></strong> <?= $r['status']==='returned'?'returned':'borrowed' ?>
          <em>"<?= h($r['btitle']) ?>"</em>
        </div>
        <span class="act-time" style="font-size: 14px;"><?= date('d M',strtotime($r['created_at'])) ?></span>
      </div>
      <?php endforeach; else: ?>
      <div class="empty" style="padding:24px;font-size: 14px;"><i class="fas fa-history"></i><p>No activity yet</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Out of stock -->
  <div class="card">
    <div class="card-head">
      <div class="card-title" style="font-size: 14px;"><i class="fas fa-exclamation-triangle"></i> Out of Stock</div>
      <a href="/lms/pages/catalog.php" class="btn btn-ghost btn-sm" style="font-size: 14px;">Catalog</a>
    </div>
    <div class="card-body" style="padding:0 18px">
      <?php if($outOfStock): foreach($outOfStock as $b): ?>
      <div class="act-item">
        <div class="act-ico br"><i class="fas fa-book"></i></div>
        <div class="act-text"><strong><?= h($b['title']) ?></strong><br><small><?= h($b['author']) ?></small></div>
        <span class="badge br">Out</span>
      </div>
      <?php endforeach; else: ?>
      <div class="empty" style="padding:24px"><i class="fas fa-check-circle" style="color:var(--green)"></i><p>All books available</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__.'/includes/footer.php'; ?>
