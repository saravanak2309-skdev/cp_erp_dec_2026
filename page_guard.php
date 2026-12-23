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
// Screens only read the session. Holding it open makes every other request of the same
// user wait until this page has finished.
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
