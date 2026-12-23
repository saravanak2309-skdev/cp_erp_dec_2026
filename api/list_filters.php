<?php
// The rules behind the filter bars of the three dashboard lists, kept in one place so
// Job Cards, Sales Quotes and Sales Invoices answer the same filter the same way.
require_once __DIR__ . '/doc_links.php';

/** "from~to" or one day, as dd-mm-yyyy or yyyy-mm-dd => [Y-m-d, Y-m-d] */
function cp_filter_dates($value)
{
	$parts = explode('~', (string)$value);
	$from = strtotime(trim($parts[0])) ?: time();
	$to = strtotime(trim($parts[1] ?? $parts[0])) ?: $from;
	return [date('Y-m-d', min($from, $to)), date('Y-m-d', max($from, $to))];
}

/** Operators only ever see their own records, whatever the page sends. */
function cp_filter_user_sql($connection, $postedUser)
{
	if (!in_array($_SESSION['user_type'] ?? '', ['ADMIN', 'SUPERADMIN'], true)) $postedUser = $_SESSION['user_name'] ?? '';
	if ($postedUser === 'all') return "created_by NOT IN (SELECT user_name FROM user_master WHERE is_hidden=1)";
	return "created_by='" . mysqli_real_escape_string($connection, $postedUser) . "'";
}

/** $wanted is 'all', WalkIn, General or a customer code */
function cp_filter_customer($wanted, $type, $code)
{
	$wanted = trim((string)$wanted);
	if (strcasecmp($wanted, 'all') === 0) return true;
	if (in_array(strtolower($wanted), ['walkin', 'general'], true)) return strcasecmp($wanted, trim((string)$type)) === 0;
	return strcasecmp($wanted, trim((string)$code)) === 0;
}

function cp_filter_paymode($wanted, $modes)
{
	return $wanted === 'all' || in_array(strtolower($wanted), array_map('strtolower', $modes), true);
}

/** jobcard_no => job card row, for every job card named in the given lists */
function cp_jobcards($connection, $lists)
{
	$cards = [];
	if ($nos = implode(',', cp_int_list(implode(',', $lists)))) {
		$qry = mysqli_query($connection, "SELECT * FROM jobcard_master WHERE jobcard_no IN ($nos)");
		while ($qry && $row = mysqli_fetch_assoc($qry)) $cards[$row['jobcard_no']] = $row;
	}
	return $cards;
}

/** How a sales quote was paid: the balance plus the advances on its job cards. */
function cp_quote_paymodes($quote, $cards)
{
	$cash = $quote['balance_cash'] > 0;
	$online = $quote['balance_gpay'] > 0;
	$credit = false;
	foreach ($cards as $card) {
		$cash = $cash || $card['advance_cash'] > 0;
		$online = $online || $card['advance_gpay'] > 0;
		$credit = $credit || strcasecmp((string)$card['customer_type'], 'Credit') === 0;
	}
	return array_keys(array_filter(['Cash' => $cash, 'Online' => $online, 'Credit' => $credit]));
}

/** A value as a JavaScript argument inside an onclick="..." attribute */
function cp_js_attr($value)
{
	return htmlspecialchars(json_encode((string)$value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES);
}