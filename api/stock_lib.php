<?php
// Shared stock arithmetic for the stock screen and the dashboard low-stock card.
// One grouped query per table: the previous per-material queries meant about 580
// full scans each time the dashboard was opened.
function cp_stock_sums($connection, $table, $column)
{
	$sums = [];
	// Joining material_master keeps MySQL's own code comparison (case and trailing spaces).
	$sql = "SELECT m.material_code, SUM(t.$column) AS total
	        FROM material_master m JOIN $table t ON t.material_code = m.material_code
	        GROUP BY m.material_code";
	if ($qry = mysqli_query($connection, $sql)) {
		while ($row = mysqli_fetch_assoc($qry)) $sums[$row['material_code']] = $row['total'];
	}
	return $sums;
}

/** Every material with its computed 'current_stock', in material_master order. */
function cp_material_stock($connection)
{
	$usage    = cp_stock_sums($connection, 'job_card_wise_material_usage', 'usage_count');
	$purchase = cp_stock_sums($connection, 'purchase_details', 'qty');
	$spill    = cp_stock_sums($connection, 'job_card_wise_material_spillage', 'spillage_count');
	$wastage  = cp_stock_sums($connection, 'wastage_master', 'qty');
	$rows = [];
	if ($qry = mysqli_query($connection, "SELECT material_code, material_name, stock_in_hand FROM material_master")) {
		while ($row = mysqli_fetch_assoc($qry)) {
			$code = $row['material_code'];
			$row['current_stock'] = $row['stock_in_hand'] - ($usage[$code] ?? 0) + ($purchase[$code] ?? 0)
			                      - ($spill[$code] ?? 0) - ($wastage[$code] ?? 0);
			$rows[] = $row;
		}
	}
	return $rows;
}