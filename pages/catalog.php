<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Book Catalog';
$p = 'catalog';

// Delete
if (isAdmin() && isset($_GET['del'])) {
  $id = (int)$_GET['del'];
  $act = db()->prepare("SELECT COUNT(*) FROM borrow_records WHERE book_id=? AND status IN ('borrowed','overdue')");
  $act->execute([$id]);
  if ($act->fetchColumn()) {
    flash('error', 'Cannot delete: book is currently borrowed.');
  } else {
    $img = db()->prepare("SELECT cover_image FROM books WHERE id=?");
    $img->execute([$id]);
    $fn = $img->fetchColumn();
    if ($fn && file_exists(UPLOAD_DIR . $fn)) @unlink(UPLOAD_DIR . $fn);
    db()->prepare("DELETE FROM books WHERE id=?")->execute([$id]);
    flash('success', 'Book deleted.');
  }
  header('Location: catalog.php');
  exit;
}

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$av = trim($_GET['av'] ?? '');
$where = [];
$params = [];
if ($q) {
  $where[] = "(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
  $params = array_merge($params, ["%$q%", "%$q%", "%$q%"]);
}
if ($cat) {
  $where[] = "b.category_id=?";
  $params[] = $cat;
}
if ($av === 'yes') $where[] = "b.available_copies>0";
if ($av === 'no')  $where[] = "b.available_copies=0";
$ws = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$books = db()->prepare("SELECT b.*,c.name cat FROM books b LEFT JOIN categories c ON b.category_id=c.id $ws ORDER BY b.title");
$books->execute($params);
$books = $books->fetchAll();
$cats = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 14px;"><a href="/lms/index.php">Dashboard</a> › Catalog</div>
    <div class="page-sub" style="font-size: 12px;"><?= count($books) ?> book(s)</div>
  </div>
  <?php if (isAdmin()): ?><a href="/lms/pages/add-book.php" class="btn btn-primary btn-sm" style="font-size: 14px;"><i class="fas fa-plus"></i> Add Book</a><?php endif; ?>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:16px">
  <div class="card-body" style="padding:12px 16px">
    <form method="GET" class="sbar">
      <div class="sbar-input" ><i class="fas fa-search"></i>
        <input type="text" name="q" class="form-control" style="font-size: 14px;" placeholder="Search title, author, ISBN…" value="<?= h($q) ?>">
      </div>
      <select name="cat" class="form-control" style="width:170px; font-size: 14px;">
        <option value="">All Categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="av" class="form-control" style="font-size: 14px; width:130px">
        <option value="">All</option>
        <option value="yes" <?= $av === 'yes' ? 'selected' : '' ?>>Available</option>
        <option value="no" <?= $av === 'no' ? 'selected' : '' ?>>Out of Stock</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm" style="font-size: 14px;"><i class="fas fa-filter"></i> Filter</button>
      <?php if ($q || $cat || $av): ?><a href="catalog.php" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th width="70px">Cover</th>
          <th>Title / Author</th>
          <th>ISBN</th>
          <th>Category</th>
          <th>Year</th>
          <th>Total</th>
          <th>Available</th>
          <th>Status</th>
          <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if ($books): foreach ($books as $b):
            $cu = coverUrl($b['cover_image']); ?>
            <tr>
              <td>
                <?php if ($cu): ?><img src="<?= $cu ?>" style="width:50px;height:46px;object-fit:cover;border-radius:4px;border:1px solid var(--border)">
                <?php else: ?><div style="width:50px;height:46px;background:#f1f5f9;border-radius:4px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center"><i class="fas fa-book" style="color:#cbd5e1;font-size:.7rem"></i></div><?php endif; ?>
              </td>
              <td><strong style="font-size:15px;"><?= h($b['title']) ?></strong><br><small style="color:var(--muted); font-size:12px;"><?= h($b['author']) ?></small></td>
              <td style="font-size:.97rem;color:var(--muted)"><?= h($b['isbn'] ?? '—') ?></td>
              <td><span class="badge bb" style="font-size:12px;"><?= h($b['cat'] ?? '—') ?></span></td>
              <td style="font-size:14px;"><?= $b['year_published'] ?? '—' ?></td>
              <td style="text-align:center;font-size:14px;"><?= $b['total_copies'] ?></td>
              <td style="text-align:center;font-weight:700;font-size:14px;color:<?= $b['available_copies'] > 0 ? 'var(--green)' : 'var(--red)' ?>"><?= $b['available_copies'] ?></td>
              <td><?= $b['available_copies'] > 0 ? '<span class="badge bg" style="font-size:12px"><i class="fas fa-check"></i> Available</span>' : '<span class="badge br" style="font-size:12px">Out</span>' ?></td>
              <?php if (isAdmin()): ?>
                <td style="display:flex;gap:10px;font-size:30px;">
                  <a href="/lms/pages/edit-book.php?id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm btn-ico" title="Edit" style="font-size: 16px;"><i class="fas fa-edit"></i></a>
                  <a href="catalog.php?del=<?= $b['id'] ?>" class="btn btn-danger btn-sm btn-ico" title="Delete"style="font-size: 16px;" data-confirm="Delete '<?= addslashes($b['title']) ?>'?"><i class="fas fa-trash"></i></a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach;
        else: ?>
          <tr>
            <td colspan="<?= isAdmin() ? 10 : 9 ?>">
              <div class="empty"><i class="fas fa-search"></i>
                <h3>No books found</h3>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>