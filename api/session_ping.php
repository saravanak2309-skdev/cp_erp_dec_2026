<?php
// Called every few minutes by js/screen-refresh.js. Opening the session renews it.
session_start();
$loggedIn = !empty($_SESSION['logged_in']) && !empty($_SESSION['user_type']);
$login = $loggedIn ? rawurlencode($_SESSION['user_name'] . '|' . $_SESSION['user_type']) : '';
session_write_close();
header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode(['logged_in' => $loggedIn, 'login' => $login]);