<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Edit Book';
$p = 'catalog';
$errors = [];
$id = (int)($_GET['id'] ?? 0);
$bk = db()->prepare("SELECT * FROM books WHERE id=?");
$bk->execute([$id]);
$bk = $bk->fetch();
if (!$bk) {
  flash('error', 'Book not found.');
  header('Location: catalog.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title  = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $isbn   = trim($_POST['isbn'] ?? '');
  $pub    = trim($_POST['publisher'] ?? '');
  $cat    = (int)($_POST['cat'] ?? 0);
  $year   = (int)($_POST['year'] ?? 0);
  $copies = max(1, (int)($_POST['copies'] ?? 1));
  $loc    = trim($_POST['location'] ?? '');
  $desc   = trim($_POST['description'] ?? '');
  $rmCover = isset($_POST['rmcover']);

  if (!$title)  $errors[] = 'Title is required.';
  if (!$author) $errors[] = 'Author is required.';
  if ($isbn) {
    $c = db()->prepare("SELECT id FROM books WHERE isbn=? AND id!=?");
    $c->execute([$isbn, $id]);
    if ($c->fetch()) $errors[] = 'ISBN already used.';
  }

  $cover = $bk['cover_image'];
  if ($rmCover && $cover) {
    if (file_exists(UPLOAD_DIR . $cover)) @unlink(UPLOAD_DIR . $cover);
    $cover = null;
  }
  if (!$errors) {
    try {
      $nc = uploadCover('cover', $cover ?? '');
      if ($nc !== $cover) $cover = $nc;
    } catch (Exception $e) {
      $errors[] = $e->getMessage();
    }
  }

  $onLoan = db()->prepare("SELECT COUNT(*) FROM borrow_records WHERE book_id=? AND status IN ('borrowed','overdue')");
  $onLoan->execute([$id]);
  $avail = max(0, $copies - (int)$onLoan->fetchColumn());

  if (!$errors) {
    db()->prepare("UPDATE books SET isbn=?,title=?,author=?,publisher=?,category_id=?,year_published=?,total_copies=?,available_copies=?,cover_image=? WHERE id=?")
      ->execute([$isbn ?: null, $title, $author, $pub, $cat ?: null, $year ?: null, $copies, $avail, $cover ?: null, $id]);
    flash('success', 'Book updated.');
    header('Location: catalog.php');
    exit;
  }
}
$cats = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$cu = coverUrl($bk['cover_image']);
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 18px;"><a href="/lms/index.php">Dashboard</a> › <a href="catalog.php">Catalog</a> › Edit</div>
    <div class="page-sub" style="font-size: 16px;"><?= h($bk['title']) ?></div>
  </div >
  <a href="catalog.php" class="btn btn-ghost btn-sm"  style="font-size:16px;color:var(--red)"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" style="margin-bottom:14px;border-radius:var(--radius)">
    <div><i class="fas fa-times-circle"></i>
      <ul style="margin:4px 0 0 18px"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
<?php endif; ?>

<div style="max-width:720px">
  <form method="POST" enctype="multipart/form-data">
    <div class="card">
      <div class="card-head" >
        <div class="card-title"  style="font-size:18px;"><i class="fas fa-book-open" ></i> Edit Details</div>
      </div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:130px 1fr;gap:24px;align-items:start">
          <div>
            <div class="form-label" style="margin-bottom:8px;font-size:14px">Cover Image</div>
            <div id="coverPreview">
              <?php if ($cu): ?><div style="position:relative;display:inline-block"><img src="<?= $cu ?>" class="cover-preview"><button type="button" onclick="clearCover()" style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#dc2626;color:#fff;border:2px solid #fff;font-size:.6rem;cursor:pointer;display:flex;align-items:center;justify-content:center">✕</button></div>
              <?php else: ?><div class="cover-placeholder"><i class="fas fa-book"></i><span>No image</span></div><?php endif; ?>
            </div>
            <?php if ($bk['cover_image']): ?>
              <label style="display:flex;align-items:center;gap:6px;margin-top:8px;font-size:.76rem;color:var(--red);cursor:pointer">
                <input type="checkbox" name="rmcover"> Remove cover
              </label>
            <?php endif; ?>
            <div class="cover-zone" style="margin-top:8px">
              <input type="file" name="cover" id="cover_image" accept="image/*">
              <i class="fas fa-cloud-upload-alt"></i>
              <p>Upload new<br><small>JPG, PNG · 5MB max</small></p>
            </div>
          </div>
          <div class="form-grid">
            <div class="form-row" ><label class="form-label"  style="font-size: 14px;">Title <span class="req">*</span></label>
              <input type="text" name="title" class="form-control" value="<?= h($_POST['title'] ?? $bk['title']) ?>" required>
            </div>
            <div class="form-grid fg2">
              <div class="form-row" ><label class="form-label"  style="font-size: 14px;">Author <span class="req">*</span></label>
                <input type="text" name="author" class="form-control" value="<?= h($_POST['author'] ?? $bk['author']) ?>" required>
              </div>
              <div class="form-row"  style="font-style:14px;"><label class="form-label"  style="font-size: 14px;">ISBN</label>
                <input type="text" name="isbn" class="form-control" value="<?= h($_POST['isbn'] ?? $bk['isbn']) ?>">
              </div>
            </div>
            <div class="form-grid fg2">
              <div class="form-row"  style="font-style:14px;"><label class="form-label"  style="font-size: 14px;">Publisher</label>
                <input type="text" name="publisher" class="form-control" value="<?= h($_POST['publisher'] ?? $bk['publisher']) ?>">
              </div>
              <div class="form-row"  style="font-style:14px;"><label class="form-label"  style="font-size: 14px;">Category</label>
                <select name="cat" class="form-control">
                  <option value="">— Select —</option>
                  <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (($_POST['cat'] ?? $bk['category_id']) == $c['id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-grid fg3">
              <div class="form-row"  style="font-style:14px;"><label class="form-label"  style="font-size: 14px;">Year</label>
                <input type="number" name="year" class="form-control" min="1000" max="<?= date('Y') ?>" value="<?= h($_POST['year'] ?? $bk['year_published']) ?>">
              </div>
              <div class="form-row"  style="font-style:14px;"><label class="form-label"  style="font-size: 14px;">Copies</label>
                <input type="number" name="copies" class="form-control" min="1" value="<?= h($_POST['copies'] ?? $bk['total_copies']) ?>">
              </div>
            </div>
          </div>
        </div>
        <div style="display:flex;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid var(--border)">
          <button type="submit" class="btn btn-primary"  style="font-size:14px;"><i class="fas fa-save"></i> Save</button>
          <a href="catalog.php" class="btn btn-ghost"  style="font-size:14px;">Cancel</a>
        </div>
      </div>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>