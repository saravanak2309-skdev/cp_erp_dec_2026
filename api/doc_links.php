<?php
// Job Card -> Sales Quote -> Invoice lookups for a whole list at once.
// sales_quotation_master.jobcard_nos and sales_invoice_master.sale_quotation_nos hold
// comma separated numbers, so looking up one number means reading the whole table.
// Reports must call these once per report, never once per row.

function cp_int_list($value)
{
	$items = is_array($value) ? $value : explode(',', (string)$value);
	return array_values(array_unique(array_filter(array_map('intval', $items))));
}

/** Rows of $table keyed by each number found in the comma separated $listCol; the lowest $orderCol wins. */
function cp_rows_by_list_member($connection, $table, $listCol, $orderCol, $columns, $numbers)
{
	$wanted = array_flip(cp_int_list($numbers));
	if (!$wanted) return [];
	$single = "'" . implode("','", array_keys($wanted)) . "'";
	$found = [];
	$sql = "SELECT $columns, $listCol AS cp_list FROM $table
	        WHERE $listCol IN ($single) OR $listCol LIKE '%,%' ORDER BY $orderCol";
	if ($qry = mysqli_query($connection, $sql)) {
		while ($row = mysqli_fetch_assoc($qry)) {
			foreach (cp_int_list($row['cp_list']) as $no) {
				if (isset($wanted[$no]) && !isset($found[$no])) $found[$no] = $row;
			}
		}
	}
	return $found;
}

/** jobcard_no => sales quote row (quotation_no, amounts, invoice_no) */
function cp_quotes_by_jobcard($connection, $jobcardNos)
{
	return cp_rows_by_list_member($connection, 'sales_quotation_master', 'jobcard_nos', 'quotation_no',
		'quotation_no, approximate_amount, discount, balance_cash, balance_gpay, invoice_no', $jobcardNos);
}

/** quotation_no => invoice_no */
function cp_invoices_by_quote($connection, $quotationNos)
{
	return cp_pick_column(cp_rows_by_list_member($connection, 'sales_invoice_master', 'sale_quotation_nos',
		'invoice_no', 'invoice_no', $quotationNos), 'invoice_no');
}

/** Numbers of every row of a finished query, leaving it ready to be read again */
function cp_result_numbers($query, $column)
{
	$nos = [];
	while ($row = mysqli_fetch_assoc($query)) $nos[] = $row[$column];
	if ($nos) mysqli_data_seek($query, 0);
	return $nos;
}

function cp_pick_column($rows, $column)
{
	return array_map(function ($row) use ($column) { return $row[$column]; }, $rows);
}

/** jobcard_no => 'BANK' or 'MANUAL': which QR its online payment used (the latest one counts) */
function cp_qr_kinds($connection, $jobcards)
{
	$kinds = [];
	if (!$nos = cp_int_list(implode(',', $jobcards))) return $kinds;
	$qry = mysqli_query($connection, "SELECT jobcard_no, ext_transaction_id FROM canara_transactions
		WHERE status IN ('SUCCESS','PENDING') AND (jobcard_no IN ('" . implode("','", $nos) . "') OR jobcard_no LIKE '%,%') ORDER BY id");
	while ($qry && $row = mysqli_fetch_assoc($qry))
		foreach (cp_int_list($row['jobcard_no']) as $no) $kinds[$no] = cp_qr_kind($row['ext_transaction_id']);
	return array_intersect_key($kinds, array_flip($nos));
}

function cp_qr_kind($extId)
{
	return strpos((string)$extId, 'MANUAL') === 0 ? 'MANUAL' : 'BANK';
}

/** Bank QR switch on the Manual QR Settings screen: row 2 of manual_qr_settings. On unless switched off. */
function cp_bank_qr_enabled($connection)
{
	try {
		$qry = mysqli_query($connection, 'SELECT enabled FROM manual_qr_settings WHERE id=2');
		$row = $qry ? mysqli_fetch_assoc($qry) : null;
	} catch (Throwable $e) {
		$row = null; // the table appears with the first Save
	}
	return (int)($row['enabled'] ?? 1) === 1;
}

/** First day (Y-m-d) this user may see in a report, or '' for no limit: administrators see all, others today and the two days before. */
function cp_report_first_day()
{
	if (in_array($_SESSION['user_type'] ?? '', ['ADMIN', 'SUPERADMIN'], true)) return '';
	return date('Y-m-d', strtotime('-2 days'));
}

function cp_qr_badge($kind)
{
	if (!$kind) return '';
	return '<span style="display:inline-block;background:' . ($kind === 'MANUAL' ? '#d97706' : '#0d6efd')
		. ';color:#fff;border-radius:4px;padding:1px 6px;font-size:0.65rem;font-weight:700;white-space:nowrap;">' . $kind . ' QR</span>';
}
