<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
$result=""; 
if(isset($_GET['from']))
{
	$from = date("Y-m-d", strtotime($_GET['from']));
	$to = date("Y-m-d", strtotime($_GET['to']));
	$sql="SELECT * FROM journal_details where dt >='".$from."' and dt<='".$to."'";  
	 
	if($query=mysqli_query($connection,$sql))
	{
		$result='<table class="table table-bordered table-hover table-condensed table-striped " id="resultDetailTable">';
			$result.='<thead class="table-dark">';
			$result.='<tr> ';
			$result.='<th>SNo</th>';
			$result.='<th>DATE</th>'; 
			$result.='<th>ACHEAD</th>';
			$result.='<th>AMOUNT</th>';
			$result.='<th>DESCRIPTION</th>';
			$result.='</tr>';
			$result.='</thead>';
			$result.='<tbody>';
			$i=1;
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$result.='<tr>';
					$result.='<td>'.$i.'</td>';
					$result.='<td>'.date("d-m-Y", strtotime($row["dt"])).'</td>';
					$result.='<td>'.$row["achead"].'</td>';
					if($row["amount"] >0)
					{
						$result.='<td>'.$row["amount"].' Cr</td>';  
					}
					else
					{
						$result.='<td>'.abs($row["amount"]).' Dr</td>';  
					}
					
					$result.='<td>'.$row["description"].'</td>'; 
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