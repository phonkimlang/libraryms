<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Add Book';
$p = 'addbook';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title  = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $isbn   = trim($_POST['isbn'] ?? '');
  $pub    = trim($_POST['publisher'] ?? '');
  $cat    = (int)($_POST['cat'] ?? 0);
  $year   = (int)($_POST['year'] ?? 0);
  $copies = max(1, (int)($_POST['copies'] ?? 1));

  $desc   = trim($_POST['description'] ?? '');

  if (!$title)  $errors[] = 'Title is required.';
  if (!$author) $errors[] = 'Author is required.';
  if ($isbn) {
    $c = db()->prepare("SELECT id FROM books WHERE isbn=?");
    $c->execute([$isbn]);
    if ($c->fetch()) $errors[] = 'ISBN already exists.';
  }

  $cover = '';
  if (!$errors) {
    try {
      $cover = uploadCover('cover');
    } catch (Exception $e) {
      $errors[] = $e->getMessage();
    }
  }

  if (!$errors) {
    db()->prepare("INSERT INTO books (isbn,title,author,publisher,category_id,year_published,total_copies,available_copies,description,cover_image) VALUES (?,?,?,?,?,?,?,?,?,?)")
      ->execute([$isbn ?: null, $title, $author, $pub, $cat ?: null, $year ?: null, $copies, $copies, $desc, $cover ?: null]);
    flash('success', "Book \"$title\" added.");
    header('Location: catalog.php');
    exit;
  }
}
$cats = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="breadcrumb" style="font-size: 18px;"><a href="/lms/index.php">Dashboard</a> › <a href="catalog.php">Catalog</a> › Add Book</div>
    
  </div>
  <a href="catalog.php" class="btn btn-ghost btn-sm" style="font-size: 14px;color:var(--red)"><i class="fas fa-arrow-left"></i> Back</a>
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
      <div class="card-head">
        <div class="card-title" style="font-size:18px;"><i class="fas fa-book-medical"></i> Book Details</div>
      </div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:130px 1fr;gap:24px;align-items:start">

          <!-- Cover upload -->
          <div>
            <div class="form-label" style="margin-bottom:8px;font-size: 14px;">Cover Image</div>
            <div id="coverPreview">
              <div class="cover-placeholder"><i class="fas fa-book"></i><span>No image</span></div>
            </div>
            <div class="cover-zone" style="margin-top:8px">
              <input type="file" name="cover" id="cover_image" accept="image/*">
              <i class="fas fa-cloud-upload-alt"></i>
              <p>Click or drag<br><small>JPG, PNG · 5MB max</small></p>
            </div>
          </div>

          <!-- Fields -->
          <div class="form-grid">
            <div class="form-row">
              <label class="form-label" style="font-size:14px;">Title <span class="req">*</span></label>
              <input type="text" name="title" class="form-control" value="<?= h($_POST['title'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-grid fg2">
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">Author <span class="req">*</span></label>
                <input type="text" name="author" class="form-control" value="<?= h($_POST['author'] ?? '') ?>" required>
              </div>
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">ISBN</label>
                <input type="text" name="isbn" class="form-control" value="<?= h($_POST['isbn'] ?? '') ?>" placeholder="978-x-xxx…">
              </div>
            </div>
            <div class="form-grid fg2">
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">Publisher</label>
                <input type="text" name="publisher" class="form-control" value="<?= h($_POST['publisher'] ?? '') ?>">
              </div>
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">Category</label>
                <select name="cat" class="form-control">
                  <option value="">— Select —</option>
                  <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($_POST['cat'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-grid fg3">
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">Year</label>
                <input type="number" name="year" class="form-control" min="1000" max="<?= date('Y') ?>" value="<?= h($_POST['year'] ?? '') ?>">
              </div>
              <div class="form-row">
                <label class="form-label" style="font-size:14px;">Copies</label>
                <input type="number" name="copies" class="form-control" min="1" value="<?= h($_POST['copies'] ?? 1) ?>">
              </div>

            </div>

          </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid var(--border)">
          <button type="submit" class="btn btn-primary" style="font-size:14px;"><i class="fas fa-plus"></i> Add Book</button>
          <a href="catalog.php" class="btn btn-ghost" style="font-size:14px;">Cancel</a>
        </div>
      </div>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>