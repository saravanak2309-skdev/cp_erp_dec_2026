<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
$result=""; 
if(isset($_GET['from']))
{
	$from = date("Y-m-d", strtotime($_GET['from']));
	$to = date("Y-m-d", strtotime($_GET['to']));
	$sql="SELECT purchase_voucher_no, purchase_date, total_after_discount_value, vendor_code
          FROM purchase_master
          WHERE purchase_date >= '$from' AND purchase_date < DATE_ADD('$to', INTERVAL 1 DAY)
          ORDER BY purchase_date DESC, purchase_voucher_no DESC";
    if($query=mysqli_query($connection,$sql))
	{
		$result='<table class="table table-bordered table-hover table-condensed table-striped " id="resultDetailTable">';
			$result.='<thead class="table-dark">';
			$result.='<tr> ';
			$result.='<th>SNo</th>';
			$result.='<th>Purchase Voucher No</th>'; 
			$result.='<th>DATE</th>';			
			$result.='<th>Amount</th>';
			$result.='<th>Vendor Code</th>';
			$result.='</tr>';
			$result.='</thead>';
			$result.='<tbody>';
			$i=1;
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$result.='<tr>';
					$result.='<td>'.$i.'</td>';
					$result.='<td>'.$row["purchase_voucher_no"].'</td>';
					$result.='<td>'.date("d-m-Y", strtotime($row["purchase_date"])).'</td>';
					$result.='<td>'.$row["total_after_discount_value"].'</td>'; 
					$result.='<td>'.htmlspecialchars($row["vendor_code"]).'</td>'; 
					$result.='</tr>';
					$i++;
			  }
			
		}
		 
		$result.='</tbody>';
		$result.='</table>';
	} 
}
echo $result;
?>