<?php
/**
 * page_guard.php
 * Include at the top of every AJAX-fragment page (after session_start).
 * If the page is opened directly in a browser (not via jQuery $.load()),
 * redirect to index.php so the full application frame is always shown.
 */
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    header("Location: index.php");
    exit;
}
if (session_status() === PHP_SESSION_NONE) session_start();
// Without a login the screens used to open anyway, with the few options that need no user type:
// an administrator then saw a limited dashboard.
if (empty($_SESSION['logged_in']) || empty($_SESSION['user_type'])) {
    http_response_code(401);
    header('X-Login-Required: 1');
    exit('Your login has ended. Please sign in again.');
}
// js/screen-refresh.js compares this with the user the page was opened for
header('X-CP-Login: ' . rawurlencode($_SESSION['user_name'] . '|' . $_SESSION['user_type']));
// Screens only read the session. Holding it open makes every other request of the same
// user wait until this page has finished.
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
