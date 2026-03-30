<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lms_db');

define('APP_NAME',      'Library MS');
define('APP_FULL_NAME', 'Library Management System');
define('FINE_PER_DAY',  0.50);
define('MAX_BORROW',    5);
define('UPLOAD_DIR',    __DIR__ . '/../uploads/books/');
define('UPLOAD_URL',    'uploads/books/');
define('MAX_IMG_SIZE',  5 * 1024 * 1024);

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;background:#fef2f2;color:#991b1b;border-radius:8px;margin:2rem;">
                <strong>Database Error:</strong> ' . htmlspecialchars($e->getMessage()) . '<br><br>
                Please check <code>includes/config.php</code> and make sure MySQL is running.<br>
                Then visit <a href="/lms/setup.php">setup.php</a> to initialise accounts.
            </div>');
        }
    }
    return $pdo;
}

// Alias for compatibility
function getDB()
{
    return db();
}
