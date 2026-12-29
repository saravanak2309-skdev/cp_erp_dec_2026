<?php
session_start();
require __DIR__ . '/require_login.php';
include '../connect_db.php';
header('Content-Type: application/json');
$action = $_GET['action'] ?? '';
$code = cp_sql_safe($_GET['code'] ?? '');

function cust_rows($sql)
{
	global $connection;
	$rows = [];
	$query = mysqli_query($connection, $sql);
	while ($query && $row = mysqli_fetch_assoc($query)) $rows[] = array_map('strval', $row);
	return $rows;
}
function cust_reply($status)
{
	echo json_encode(['status' => $status]);
	exit;
}
/** The form, as sent and made safe for SQL. */
function cust_form()
{
	$fields = ['code', 'name', 'customertype', 'address1', 'address2', 'city', 'state', 'stateName', 'gst', 'phone', 'email'];
	$sent = json_decode(file_get_contents('php://input'), true) ?: [];
	$form = [];
	foreach ($fields as $field) $form[$field] = cp_sql_safe((string)($sent[$field] ?? ''));
	$form['opening_balance'] = floatval($sent['opening_balance'] ?? 0);
	return $form;
}
/** Run all the statements or none of them. */
function cust_save($statements)
{
	global $connection;
	mysqli_begin_transaction($connection);
	try {
		foreach ($statements as $sql)
			if (!mysqli_query($connection, $sql)) throw new Exception(mysqli_error($connection));
		mysqli_commit($connection);
	} catch (Throwable $e) {
		mysqli_rollback($connection);
		error_log('Customer Master: ' . $e->getMessage());
		cust_reply('The customer could not be saved. Please check the details and try again.');
	}
}

if ($action == 'read') {
	echo json_encode(cust_rows("SELECT * FROM customer_master"));
}
elseif ($action == 'search') {
	$type = cp_sql_safe($_GET['ct'] ?? 'all');
	// A customer can be both, stored as "CREDITCUSTOMER:VENDOR"
	echo json_encode(cust_rows("SELECT * FROM customer_master" . ($type == 'all' ? '' : " WHERE customer_type LIKE '%$type%'")));
}
elseif ($action == 'create') {
	$d = cust_form();
	$d['code'] = trim($d['code']);
	$d['name'] = trim($d['name']);
	if ($d['code'] === '' || $d['name'] === '') cust_reply('Enter the customer code and name');
	if (preg_match('/^.{51}/us', stripslashes($d['code']))) cust_reply('Customer code can have at most 50 characters');
	if (preg_match('/[~^]/', $d['code'] . $d['name'])) cust_reply('Customer code and name cannot contain ~ or ^');
	if (cust_rows("SELECT achead FROM achead_master WHERE achead=LEFT('{$d['code']}',30)")) cust_reply('Customer(account head) Code Already Exists');
	if (cust_rows("SELECT customer_code FROM customer_master WHERE customer_code='{$d['code']}'")) cust_reply('Customer Code Already Exists');
	if (cust_rows("SELECT customer_code FROM customer_master WHERE customer_name='{$d['name']}'")) cust_reply('Customer Name Already Exists');
	if (trim($d['gst']) !== '' && cust_rows("SELECT customer_code FROM customer_master WHERE gst_no='{$d['gst']}'")) cust_reply('GST Number Already Exists');
	cust_save([
		"INSERT INTO customer_master (customer_code,customer_name,customer_type,customer_addr1,customer_addr2,customer_city,customer_state_code,customer_state,gst_no,mobile_no,customer_email_id)
			VALUES ('{$d['code']}','{$d['name']}','{$d['customertype']}','{$d['address1']}','{$d['address2']}','{$d['city']}','{$d['state']}','{$d['stateName']}','{$d['gst']}','{$d['phone']}','{$d['email']}')",
		"INSERT INTO achead_master (achead,acname,actype,opening_balance) VALUES ('{$d['code']}','{$d['name']}','sundry',{$d['opening_balance']})",
		"INSERT INTO journal_details (dt,achead,description,amount,link_key) VALUES ('2025-12-08','{$d['code']}','Opening Balance',{$d['opening_balance']},LEFT('OPBAL_{$d['code']}',30))",
	]);
	cust_reply('Success');
}
elseif ($action == 'update') {
	$d = cust_form();
	$d['name'] = trim($d['name']);
	$now = cust_rows("SELECT customer_name FROM customer_master WHERE customer_code='{$d['code']}'");
	if (!$now) cust_reply('This customer was not found. Close this window and open Edit again.');
	if ($d['name'] === '') cust_reply('Enter the customer name');
	$renamed = stripslashes($d['name']) !== trim($now[0]['customer_name']);
	if ($renamed) {
		if (preg_match('/[~^]/', $d['name'])) cust_reply('Customer name cannot contain ~ or ^');
		if (cust_rows("SELECT customer_code FROM customer_master WHERE customer_name='{$d['name']}' AND customer_code<>'{$d['code']}'")) cust_reply('Customer Name Already Exists');
	}
	else $d['name'] = cp_sql_safe($now[0]['customer_name']); // stray spaces in an old name are kept: trimmed, it can clash with another customer
	// Vouchers and the trial balance show the name kept in achead_master
	$account_name = $renamed ? "acname=LEFT('{$d['name']}',100), " : '';
	// achead_master.achead and link_key hold 30 characters, so longer codes are cut short in them
	cust_save([
		"UPDATE customer_master SET customer_name='{$d['name']}', customer_type='{$d['customertype']}', customer_addr1='{$d['address1']}', customer_addr2='{$d['address2']}',
			customer_city='{$d['city']}', customer_state_code='{$d['state']}', customer_state='{$d['stateName']}', gst_no='{$d['gst']}', mobile_no='{$d['phone']}',
			customer_email_id='{$d['email']}' WHERE customer_code='{$d['code']}'",
		"UPDATE achead_master SET {$account_name}opening_balance={$d['opening_balance']} WHERE achead=LEFT('{$d['code']}',30)",
		"UPDATE journal_details SET amount={$d['opening_balance']} WHERE achead='{$d['code']}' AND link_key=LEFT('OPBAL_{$d['code']}',30)",
	]);
	cust_reply('Success');
}
elseif ($action == 'delete') {
	if (!cust_rows("SELECT customer_code FROM customer_master WHERE customer_code='$code'")) cust_reply('This customer was not found.');
	cust_save([
		"DELETE FROM customer_master WHERE customer_code='$code'",
		"DELETE FROM achead_master WHERE achead=LEFT('$code',30)",
		"DELETE FROM journal_details WHERE achead='$code' AND link_key=LEFT('OPBAL_$code',30)",
	]);
	cust_reply('ok');
}
elseif ($action == 'editrow') {
	$rows = cust_rows("SELECT * FROM customer_master WHERE customer_code='$code'");
	if ($rows) $rows[0]['opening_balance'] = 
		cust_rows("SELECT amount FROM journal_details WHERE achead='$code' AND link_key=LEFT('OPBAL_$code',30)")[0]['amount']
		?? cust_rows("SELECT opening_balance FROM achead_master WHERE achead=LEFT('$code',30)")[0]['opening_balance'] ?? 0;
	echo json_encode($rows);
}
