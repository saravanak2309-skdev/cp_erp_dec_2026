<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
$result=""; 
if(isset($_GET['job_card_no']))
{
	$sql="SELECT A.*,B.machine_name FROM job_card_wise_machine_usage as A join machine_master as B on A.machine_code=B.machine_code where jobcard_no=".$_GET['job_card_no'];  
	 
	if($query=mysqli_query($connection,$sql))
	{
		$result='<table class="table table-bordered table-hover table-condensed table-striped ">';
			$result.='<thead>';
			$result.='<tr> ';
			$result.='<th>SNo</th>';
			$result.='<th>Machine Name</th>'; 
			$result.='<th>Usage</th>';
			$result.='</tr>';
			$result.='</thead>';
			$result.='<tbody>';
			$i=1;
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$result.='<tr>';
					$result.='<td>'.$i.'</td>';
					$result.='<td>'.$row["machine_name"].'</td>';
					$result.='<td>'.$row["usage_count"].'</td>'; 
					$result.='</tr>';
			  }
			
		}
		else
		{
			$result.='<tr><td colspan="3"><center>No Data</center></td></tr>';
		}
		$result.='</tbody>';
		$result.='</table>';
	} 
}
echo $result;
?>