<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
$result=""; 
require_once __DIR__ . '/stock_lib.php';

$dt=date("Y-m-d");
	$stock_rows = cp_material_stock($connection);
	{
		$result='<table class="table table-bordered table-hover table-condensed table-striped " id="resultDetailTable">';
			$result.='<thead class="table-dark">';
			$result.='<tr> ';
			$result.='<th>SNo</th>'; 
			$result.='<th>Material Code</th>';
			$result.='<th>Material Name</th>';
			$result.='<th>Stock In Hand</th>';
			$result.='<th>Low Stock Warning</th>';
			$result.='</tr>';
			$result.='</thead>';
			$result.='<tbody>';
			$i=1;
		if($stock_rows)
		{ 
			 foreach($stock_rows as $row) {
					$current_stock = $row["current_stock"];
					$result.='<tr>';
					$result.='<td>'.$i.'</td>';
					$result.='<td>'.$row["material_code"].'</td>';
					$result.='<td>'.$row["material_name"].'</td>';
					if($current_stock <= 0) {
						$result.='<td style="color:#dc2626;font-weight:700;">Out of Stock</td>';
						$result.='<td style="background-color:red;color:#fff;font-weight:600;"> Order Now</td>';
					} else {
						$result.='<td>'.$current_stock.'</td>';
						$result.='<td'.($current_stock<100?' style="background-color:red;color:#fff;font-weight:600;"> Order Now':'>').'</td>';
					}
					$result.='</tr>';
					$i++;
					
					
			  }
			
		}
		 
		$result.='</tbody>';
		$result.='</table>';
	} 
 
echo $result;
?>