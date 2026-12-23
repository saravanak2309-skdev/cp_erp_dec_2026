<?php
error_reporting(0);
if (!isset($_SESSION)) { // opened directly; dashboard.php includes this file with its session already read
	session_start();
	require __DIR__ . '/require_login.php';
}
include_once '../connect_db.php';
$result="";
require_once __DIR__ . '/stock_lib.php';

$dt=date("Y-m-d");
	$stock_rows = cp_material_stock($connection);
	{
		$result.='<table class="low-stock-table">';
			$result.='<thead><tr>';
			$result.='<th>Item name</th>';
			$result.='<th style="text-align:right;">Stock</th>';
			$result.='</tr></thead>';
			$result.='<tbody>';
			$i=1;
		if($stock_rows)
		{
			 foreach($stock_rows as $row) {
					$current_stock = $row["current_stock"];
					if($current_stock<250)
					{
					if($current_stock <= 0) {
						$result.='<tr>';
						$result.='<td>'.$row["material_name"].'</td>';
						$result.='<td class="stock-val"><span class="stock-badge" style="background:#dc2626;color:#fff;font-size:0.6rem;white-space:nowrap;padding:2px 6px;">Out of Stock</span></td>';
						$result.='</tr>';
					} else {
						$badge_class = ($current_stock < 100) ? 'stock-badge' : 'stock-badge warn';
						$result.='<tr>';
						$result.='<td>'.$row["material_name"].'</td>';
						$result.='<td class="stock-val"><span class="'.$badge_class.'">'.$current_stock.'</span></td>';
						$result.='</tr>';
					}
					$i++;
					}
			  }
		}
		$result.='</tbody>';
		$result.='</table>';
	}

echo $result;
?>
