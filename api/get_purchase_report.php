<?php
session_start();
session_write_close(); // Release the session before running the query.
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
			$result=$result.'<thead class="table-dark">';
			$result=$result.'<tr> ';
			$result=$result.'<th>SNo</th>';
			$result=$result.'<th>Purchase Voucher No</th>'; 
			$result=$result.'<th>DATE</th>';			
			$result=$result.'<th>Amount</th>';
			$result=$result.'<th>Vendor Code</th>';
			$result=$result.'</tr>';
			$result=$result.'</thead>';
			$result=$result.'<tbody>';
			$i=1;
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$result=$result.'<tr>';
					$result=$result.'<td>'.$i.'</td>';
					$result=$result.'<td>'.$row["purchase_voucher_no"].'</td>';
					$result=$result.'<td>'.date("d-m-Y", strtotime($row["purchase_date"])).'</td>';
					$result=$result.'<td>'.$row["total_after_discount_value"].'</td>'; 
					$result=$result.'<td>'.htmlspecialchars($row["vendor_code"]).'</td>'; 
					$result=$result.'</tr>';
					$i++;
			  }
			
		}
		 
		$result=$result.'</tbody>';
		$result=$result.'</table>';
	} 
}
echo $result;
?>