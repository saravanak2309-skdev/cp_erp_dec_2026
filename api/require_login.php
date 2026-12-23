<?php
// Include after session_start() in every API that saves something. Without it, a save made
// after the login had timed out was stored with a blank or 'system' user name.
if (empty($_SESSION['logged_in']) || empty($_SESSION['user_name'])) {
	http_response_code(401);
	header('X-Login-Required: 1');
	exit('Your login has ended. Please sign in again; nothing was saved.');
}
session_write_close(); // Only read from here on, so other screens need not wait.