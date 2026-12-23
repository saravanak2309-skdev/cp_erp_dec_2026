<?php
/* ================================================================
   save_job_card_close_details.php
   Saves job card closing data including per-item discounts.
   Column names verified against jobcard_master schema.
   ================================================================ */
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';

$result = "Failed";

if(isset($_POST['jobcard_no']) && $_POST['jobcard_no'] != "")
{
	$jobcard_no             = mysqli_real_escape_string($connection, $_POST['jobcard_no']);
	$cust_type              = mysqli_real_escape_string($connection, $_POST['cust_type']);
	$close_job_card_type    = mysqli_real_escape_string($connection, $_POST['close_job_card_type']);
	$is_bal_in_cash         = intval($_POST['is_bal_in_cash']);
	$is_bal_in_gpay         = intval($_POST['is_bal_in_gpay']);
	$balance_cash           = floatval($_POST['balance_cash']);
	$balance_gpay           = floatval($_POST['balance_gpay']);
	$discount               = floatval($_POST['discount']);
	$balance_received_total = floatval($_POST['balance_received_total']);
	$total_item_discount    = floatval($_POST['total_item_discount'] ?? 0);

	/* ── 1. Save per-item discounts into jobcard_details ── */
	if(isset($_POST['item_discount_details']) && $_POST['item_discount_details'] != "")
	{
		$item_discount_details = json_decode($_POST['item_discount_details'], true);

		if(is_array($item_discount_details))
		{
			foreach($item_discount_details as $item)
			{
				$detail_id     = intval($item['jobcard_details_id']);
				$item_discount = floatval($item['item_discount']);

				if($detail_id > 0)
				{
					$sql_item = "UPDATE jobcard_details
					             SET    item_discount = $item_discount
					             WHERE  jobcard_details_id = $detail_id
					               AND  jobcard_no = $jobcard_no";
					mysqli_query($connection, $sql_item);
				}
			}
		}
	}

	/* ── 2. Save spillage, in the same tables as "Mark as completed" ── */
	$spillage_lists = ['material_spillage_details' => true, 'machine_spillage_details' => false];
	foreach($spillage_lists as $list => $is_material)
	{
		foreach((array)json_decode($_POST[$list] ?? '', true) as $row)
		{
			$count   = floatval($row['spillage_count'] ?? 0);
			$machine = mysqli_real_escape_string($connection, $row['machine_code'] ?? '');
			if($count <= 0) continue;
			if($is_material)
				$sql_spill = "INSERT INTO job_card_wise_material_spillage (jobcard_no, jobcard_date, material_code, machine_code, spillage_count)
				              VALUES ('$jobcard_no', NOW(), '".mysqli_real_escape_string($connection, $row['material_code'] ?? '')."', '$machine', $count)";
			else
				$sql_spill = "INSERT INTO job_card_wise_machine_spillage (jobcard_no, jobcard_date, machine_code, spillage_count)
				              VALUES ('$jobcard_no', NOW(), '$machine', $count)";
			mysqli_query($connection, $sql_spill);
		}
	}

	/* ── 3. Update jobcard_master with correct column names ──
	   Verified columns from SHOW COLUMNS:
	     job_card_closed        tinyint  ← marks card as closed
	     job_card_closed_on     datetime ← when closed
	     jobcard_closed_by      varchar  ← who closed
	     is_bal_in_gpay         tinyint
	     is_bal_in_cash         tinyint
	     balance_gpay           decimal
	     balance_cash           decimal
	     balance_received_total decimal
	     discount_amount        decimal  ← whole-card discount
	     item_discount_total    decimal  ← sum of per-item discounts
	   ──────────────────────────────────────────────────────── */
	$closed_by = mysqli_real_escape_string($connection, $_SESSION['user_name']);
	$closed_on = date('Y-m-d H:i:s');

	$sql_master = "UPDATE jobcard_master
	               SET
	                 job_card_closed        = 1,
	                 job_card_closed_on     = '$closed_on',
	                 jobcard_closed_by      = '$closed_by',
	                 is_bal_in_cash         = $is_bal_in_cash,
	                 is_bal_in_gpay         = $is_bal_in_gpay,
	                 balance_cash           = $balance_cash,
	                 balance_gpay           = $balance_gpay,
	                 discount_amount        = $discount,
	                 balance_received_total = $balance_received_total,
	                 item_discount_total    = $total_item_discount
	               WHERE jobcard_no         = $jobcard_no";

	if(mysqli_query($connection, $sql_master))
	{
		$result = "Success";
	}
	else
	{
		$result = "Failed: " . mysqli_error($connection);
	}
}

echo $result;
?>
