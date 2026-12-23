<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
include_once 'doc_links.php';
$result=""; 
if(isset($_POST['from']))
{
	$from = date("Y-m-d", strtotime($_POST['from']));
	$to = date("Y-m-d", strtotime($_POST['to']));
	$current_date=date("Y-m-d");

/*	$status =  $_POST['status'] ;
 	if($status == "All") */
		$sql="SELECT * FROM jobcard_master where jobcard_date >='".$from."' and jobcard_date<='".$to."'";  
/* 	else if($status == "Open")
		$sql="SELECT * FROM jobcard_master where jobcard_date >='".$from."' and jobcard_date<='".$to."' and job_card_closed=1";  
	else if($status == "Close")
		$sql="SELECT * FROM jobcard_master where jobcard_date >='".$from."' and jobcard_date<='".$to."' and job_card_closed=0";  */ 
	$customer_code_txt=mysqli_real_escape_string($connection, $_POST["customer_code_txt"]);
	if($customer_code_txt!="all")
	{
		if($customer_code_txt=="walkin")
		{
			$sql.=" and customer_type='WalkIn'";
		}elseif($customer_code_txt=="general")
		{
			$sql.=" and customer_type='General'";
		}else
		{
			$sql.=" and TRIM(customer_code)=TRIM('".$customer_code_txt."')";
		}
	}
	$user_name_txt=$_POST["user_name_txt"];
	if($user_name_txt!="all")
	{
		$sql.=" and created_by='".mysqli_real_escape_string($connection, $_POST["user_name_txt"])."'";
	} else {
		$sql.=" and created_by NOT IN (SELECT user_name FROM user_master WHERE is_hidden=1)";
	}
	$sql.=" order by jobcard_no";
	//$result.=$sql."<br>";
	$pay_mode_txt=$_POST["pay_mode_txt"];
	$result.='<div class="row"><div class="col-10"  id="printable_div">';
	$total_cash=0.0;
	$total_credit=0.0;
	$total_void=0.0;
	$total_online=0.0;
	$total_discount=0.0;
	$total_tax=0.0;
	if($query=mysqli_query($connection,$sql))
	{
		$result.='<table class="table table-bordered table-hover table-condensed table-striped " id="resultDetailTable">';
			$result.='<thead class="table-dark">';
			$result.='<tr> ';
			$result.='<th>S.No</th>';
			$result.='<th>JC Date</th>'; 
			$result.='<th>JC No</th>';
			$result.='<th>SQ No</th>';
			$result.='<th>Customer</th>';
			$result.='<th>User</th>';
			$result.='<th>Time</th>';
			//$result.='<th>JC Details</th>';
			$result.='<th>App.Amount</th>';
			$result.='<th>Adv.Amount</th>';
			$result.='<th>Paymode</th>';
			$result.='<th>Actions</th>';
			$result.='</tr>';
			$result.='</thead>';
			$result.='<tbody>';
			$i=1;
			$quotes=cp_quotes_by_jobcard($connection, cp_result_numbers($query,'jobcard_no'));
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$td_str="<td>";
					$highlightCSS="";
					$customer_type=$row["customer_type"];
					if($customer_type=="Credit"){ $td_str='<td class="highlight">';	$highlightCSS=' class="highlight"'; }
					$modes = [];
                    if ($row["void_job_card"]) {
                        $modes[] = "void";
                    } else {
                        if (strcasecmp($customer_type, "Credit") === 0) $modes[] = "credit";
                        if ($row["advance_gpay"] > 0) $modes[] = "online";
                        if ($row["advance_cash"] > 0) $modes[] = "cash";
                    }
                    if($pay_mode_txt=="all" || in_array($pay_mode_txt, $modes, true))
					{

						$result.='<tr>'; 					
						$result.=$td_str.$i.'</td>';
						$result.=$td_str.date("d-m-Y", strtotime($row["jobcard_date"])).'</td>';
						$result.=$td_str.'<a  target="_blank" href="jc_print_out.php?jc='.$row["jobcard_no"].'">'.$row["jobcard_no"].'</a></td>';
						$result.=$td_str.($quotes[$row["jobcard_no"]]["quotation_no"] ?? '').'</td>';
						
						$customer_name=$row["customer_name"];
						if($row["customer_type"]!="Credit")
						{
							if($customer_name=="")
								$customer_name=$row["customer_type"];
							else
								$customer_name=$row["customer_type"] ."-".$customer_name;
							$customer_mobile_no=$row["customer_mobile_no"];
							if($customer_mobile_no!="")
								$customer_name.=" - ".$customer_mobile_no;
						}						
						else
						{

							if(!$row["void_job_card"])								
								$total_credit+=$row["approximate_amount"];
						}
						$result.=$td_str.htmlspecialchars($customer_name).'</td>';					
						$result.=$td_str.$row["created_by"].'</td>';
						$result.=$td_str.date("h:i:s", strtotime($row["created_dt_tm"])).'</td>';
						$result.='<td align="right"'.$highlightCSS.'>'.$row["approximate_amount"].'</td>';
						$advance_amount=$row["advance_amount"];
						if($advance_amount==0)$advance_amount="";
						$result.=$td_str.$advance_amount.'</td>';
						if (!$row["void_job_card"]) {
                            $total_online += $row["advance_gpay"];
                            $total_cash += $row["advance_cash"];
                        }
                        $pay_mode = implode(", ", array_map("ucfirst", $modes));
                        $result.=$td_str.$pay_mode.'</td>';

						$result.=$td_str.'<a  onclick="showJobCard('.$row["jobcard_no"].','."''".')"><i class="fas fa-desktop"></i></a></td>';
						$result.='</tr>';
						$i++;
					}
/* 					else
					{
						$result.="<tr><td>".$pay_mode_txt." Vs ".$pay_mode."</td></tr>";
					} */
			 }
			
		}
		 
		$result.='</tbody>';
		$result.='</table>';
	} 
	$result.='</div>';
	$result.='<div class="col-2 text-bg-light" style="border-left:1px inset #ccc;" >';
	$result.='<div class="text-center bg-success text-white"><h5 class="mb-0">SUMMARY</h5></div>';
	$result.='<div  id="card_1">';
	$result.='<table width="100%">';
	$result.='<tr><td align="right" width="50%">'."Cash : ".'</td><td><div style="border:1px solid black;text-color:black;background-color:white;text-align:right;padding:2px;">'.ind_money($total_cash,2)."</div></td></tr>";
	$result.='<tr><td align="right">'."Credit : ".'</td><td><div style="border:1px solid black;text-color:black;background-color:white;text-align:right;padding:2px;">'.ind_money($total_credit,2)."</div></td></tr>";
	$result.='<tr><td align="right">'."Online : ".'</td><td><div style="border:1px solid black;text-color:black;background-color:white;text-align:right;padding:2px;">'.ind_money($total_online,2)."</div></td></tr>";
	$result.='</table>';
	$result.='</div>';
			$result.='<div class="col-12"  style="border:0px solid #ccc; padding:5px;">';
	$result.='<br> <center><button type="button" class="btn btn-primary btn-sm" onclick="printJobCardDiv('."'printable_div'".')">PRINT</button><br><br>';
	$result.='<button type="button" class="btn btn-secondary btn-sm" onclick="fnSideMenu(1)">Close</button></center>';
	$result.='</div>';
	$result.='</div>';

	$result.='</div>';
}
echo $result;
?>