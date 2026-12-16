<?php
/* logout.php - fully destroys the session (login + cart) */
session_start();
$_SESSION = [];                                   // 1) clear all session data
if (ini_get('session.use_cookies')) {             // 2) delete the session cookie
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();                                // 3) destroy the session on the server
header('Location: login.php?out=1');
exit;
