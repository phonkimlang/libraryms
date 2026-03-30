<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function loggedIn()
{
    return isset($_SESSION['uid']);
}
function isAdmin()
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function requireLogin()
{
    if (!loggedIn()) {
        header('Location: /lms/login.php');
        exit;
    }
}
function requireAdmin()
{
    requireLogin();
    if (!isAdmin()) {
        flash('error', 'Access denied.');
        header('Location: /lms/index.php');
        exit;
    }
}

function doLogin($username, $password)
{
    $s = db()->prepare("SELECT * FROM staff WHERE username=? AND status='active'");
    $s->execute([$username]);
    $u = $s->fetch();
    if ($u && password_verify($password, $u['password'])) {
        $_SESSION['uid']       = $u['id'];
        $_SESSION['username']  = $u['username'];
        $_SESSION['full_name'] = $u['full_name'];
        $_SESSION['role']      = $u['role'];
        return $u;
    }
    return false;
}

function doLogout()
{
    session_destroy();
    header('Location: /lms/login.php');
    exit;
}

function h($s)
{
    return htmlspecialchars(strip_tags(trim((string)$s)));
}

function flash($type, $msg)
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash()
{
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function nextStudentID()
{
    $last = db()->query("SELECT student_id FROM students ORDER BY id DESC LIMIT 1")->fetchColumn();
    $n = $last ? (int)substr($last, 4) + 1 : 1;
    return 'STD-' . str_pad($n, 4, '0', STR_PAD_LEFT);
}

function nextBorrowCode()
{
    $last = db()->query("SELECT borrow_code FROM borrow_records ORDER BY id DESC LIMIT 1")->fetchColumn();
    $n = $last ? (int)substr($last, 9) + 1 : 1;
    return 'BRW-' . date('Y') . '-' . str_pad($n, 5, '0', STR_PAD_LEFT);
}

function calcFine($due, $ret = null)
{
    $d = new DateTime($due);
    $r = $ret ? new DateTime($ret) : new DateTime();
    return $r > $d ? $d->diff($r)->days * FINE_PER_DAY : 0;
}

function markOverdue()
{
    db()->exec("UPDATE borrow_records SET status='overdue' WHERE status='borrowed' AND due_date < CURDATE()");
}

function uploadCover($field, $old = '')
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return $old;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception('Upload error ' . $f['error']);
    if ($f['size'] > MAX_IMG_SIZE) throw new Exception('Image too large (max 5MB).');
    $fi   = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($fi, $f['tmp_name']);
    finfo_close($fi);
    $ok   = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mime, $ok)) throw new Exception('Invalid image type.');
    $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $name = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) throw new Exception('Could not save file.');
    if ($old && file_exists(UPLOAD_DIR . $old)) @unlink(UPLOAD_DIR . $old);
    return $name;
}

function coverUrl($name)
{
    if ($name && file_exists(UPLOAD_DIR . $name)) return '/lms/' . UPLOAD_URL . $name;
    return '';
}
