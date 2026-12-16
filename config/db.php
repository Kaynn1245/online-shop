<?php
/*
 * config/db.php  -  DATABASE CONNECTION
 * ------------------------------------------------------------
 * Change the 4 values below if your MySQL settings are different.
 * WAMP default: user = root, password = (empty)
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tech-store');

/*
 * Optional: if links/CSS look broken, set your folder URL here, e.g. '/tech-store'
 * Leave it as null to let the site detect it automatically.
 */
$BASE_URL_MANUAL = null;

// Make MySQLi throw exceptions so errors are easy to catch.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('<h2 style="font-family:sans-serif">Database connection failed</h2>
         <p style="font-family:sans-serif">Check <code>config/db.php</code> and make sure you imported
         <code>database.sql</code> in phpMyAdmin.<br><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
}

// Work out the site URL (e.g. /tech-store) so links work from any folder depth.
if ($BASE_URL_MANUAL !== null) {
    define('BASE_URL', rtrim($BASE_URL_MANUAL, '/'));
} else {
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = ($doc && strncasecmp($root, $doc, strlen($doc)) === 0) ? substr($root, strlen($doc)) : '';
    define('BASE_URL', rtrim($base, '/'));
}
