<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
require_once __DIR__ . '/doc_links.php';
$result=""; 
if(isset($_POST['from']))
{
	$from = date("Y-m-d", strtotime($_POST['from']));
	$to = date("Y-m-d", strtotime($_POST['to']));
	$sql="SELECT * FROM sales_invoice_master where invoice_dt_tm between '".$from." 00:00:00' and '".$to." 23:59:59'";
	$result.='<div class="row"><div class="col-7 mx-auto" id="printable_div">';
	$total_cash=0.0;
	$total_credit=0.0;
	$total_online=0.0;
	$total_discount=0.0;
	$total_tax=0.0;	

	$Cr_Cash=0;$Cr_SB=0;$Cr_CA=0;$Cr_TotAmt=0;
	$JC_Cash=0;$JC_Gpay=0;$JC_TotAmt=0;$JC_SB=0;$JC_CA=0;
	$Tot_Coll_Cash=0;$Tot_Coll_CA=0;$Tot_Coll_SB=0;
	$GST_Sales_Cash=0;$GST_Sales_CA=0;$GST_Sales_SB=0;$GST_Sales_TotAmt=0;
	$Sales_Cash=0;$Sales_CA=0;$Sales_SB=0;$Sales_TotAmt=0;
	$Sales_Credit=0;$Sales_Void=0;$Sales_DiscAmt=0 ;
	$GST_Total_Tax=0;$GST_Total_Value=0;$GST_Inv_Count=0;
	
	
	$JC_Nos='';
	$Quotation_Nos='';
	$Invoice_Nos='';
	if($query=mysqli_query($connection,$sql))
	{
		if(mysqli_num_rows($query)>0)
		{ 
			 while($row=mysqli_fetch_array($query)) {
					$GST_Inv_Count+=1;
					$GST_Total_Value+=$row["net_total"];
					$GST_Total_Tax+=$row["total_tax"];
			  }
			
		}		 
	} 
	
	
	// ── JOB CARD ADV AMT ────────────────────────────────────────────────────────
	// Rule: JC Adv = money received TODAY as advance on a Job Card.
	//   Open JCs:   always count advance (no SQ yet, no risk of double-count).
	//   Closed JCs: count advance ONLY when it is a real partial advance —
	//               i.e. the linked SQ collected LESS than the full net payable.
	//               When walk-in pays full amount as advance and SQ balance_cash
	//               equals that full amount, advance_txt = 0, so we skip it here
	//               and it is already captured in the Sales Quote balance section.
	$summary_sql="Select * from jobcard_master where created_dt_tm BETWEEN '".$from." 00:00:00' and '".$to." 23:59:59'";
	if($summary_query=mysqli_query($connection,$summary_sql))
	{
		if(mysqli_num_rows($summary_query)>0)
		{
			$summary_rows = mysqli_fetch_all($summary_query, MYSQLI_ASSOC);
			$sq_map = cp_quotes_by_jobcard($connection, array_column($summary_rows, 'jobcard_no'));
			foreach($summary_rows as $summary_row)
			{
				if(!$summary_row["void_job_card"]){
					$adv_cash = floatval($summary_row["advance_cash"]);
					$adv_sb   = floatval($summary_row["advance_gpay"]);
					if(!$summary_row["job_card_closed"]){
						// Open JC: advance not yet absorbed into any SQ balance
						$JC_Cash += $adv_cash;
						$JC_SB   += $adv_sb;
					} else if ($adv_cash > 0 || $adv_sb > 0) {
						// Closed JC: check linked SQ to see if it is a real partial advance
						$jc_no_s = intval($summary_row["jobcard_no"]);
						if ($sq_lr = $sq_map[$jc_no_s] ?? null) {
							$net_p   = floatval($sq_lr['approximate_amount']) - floatval($sq_lr['discount']);
							$bal_col = floatval($sq_lr['balance_cash']) + floatval($sq_lr['balance_gpay']);
							$cr_amt  = ($summary_row['customer_type'] == 'Credit') ? $net_p : 0;
							$adv_txt = max(0, $net_p - $bal_col - $cr_amt);
							if ($adv_txt > 0) {
								// Real advance: add to JC Adv section
								$JC_Cash += $adv_cash;
								$JC_SB   += $adv_sb;
							}
							// If adv_txt = 0: full payment stored as balance_cash in SQ,
							// already counted in Sales Quote section below — skip here.
						}
					}
				}
				if($summary_row["void_job_card"]==1)
					$Sales_Void += $summary_row["approximate_amount"];
				else
					$Sales_TotAmt += $summary_row["approximate_amount"];
			}
			$JC_TotAmt = $JC_Cash + $JC_SB;
		}
	}

	$Quotation_Nos=rtrim($Quotation_Nos, ", ");
	$Invoice_Nos=rtrim($Invoice_Nos, ", ");
	if($Invoice_Nos!="")
	{
		$summary_sql="Select IFNULL(sum(approximate_amount),0) as GST_Sales_Cash from sales_invoice_master where invoice_no in (".$Invoice_Nos.")"; 
		
		if($summary_query=mysqli_query($connection,$summary_sql))
		{
			if(mysqli_num_rows($summary_query)>0)
			{ 
				if($summary_row=mysqli_fetch_array($summary_query)) 
				{
					$GST_Sales_Cash=$summary_row["GST_Sales_Cash"];
					$GST_Sales_CA=0;
					$GST_Sales_SB=0;
					$GST_Sales_TotAmt=$GST_Sales_Cash+$GST_Sales_CA+$GST_Sales_SB;
				}
			}
		}
	}
	if($Invoice_Nos!="")
	{
		$summary_sql="Select IFNULL(sum(approximate_amount),0) as GST_Sales_Cash from sales_invoice_master where invoice_no in (".$Invoice_Nos.")"; 
		if($summary_query=mysqli_query($connection,$summary_sql))
		{
			if(mysqli_num_rows($summary_query)>0)
			{ 
				if($summary_row=mysqli_fetch_array($summary_query)) 
				{
					$GST_Sales_Cash=$summary_row["GST_Sales_Cash"];
					$GST_Sales_CA=0;
					$GST_Sales_SB=0;
					$GST_Sales_TotAmt=$GST_Sales_Cash+$GST_Sales_CA+$GST_Sales_SB;
				}
			}
		}
	}
	$summary_sql="Select IFNULL( sum(amount),0) as Cr_Cash from receipt_voucher where voucher_date  between '".$from." 00:00:00' and '".$to." 23:59:59' and account_head='Cash' ";
	if($summary_query=mysqli_query($connection,$summary_sql))
	{
		if(mysqli_num_rows($summary_query)>0)
		{ 
			if($summary_row=mysqli_fetch_array($summary_query)) 
			{
				$Cr_Cash=$summary_row["Cr_Cash"]; 
			}
		}
	}
	$summary_sql="Select IFNULL( sum(amount),0) as Cr_CA from receipt_voucher where voucher_date  between '".$from." 00:00:00' and '".$to." 23:59:59' and account_head='CA' ";
	if($summary_query=mysqli_query($connection,$summary_sql))
	{
		if(mysqli_num_rows($summary_query)>0)
		{ 
			if($summary_row=mysqli_fetch_array($summary_query)) 
			{
				$Cr_CA=$summary_row["Cr_CA"]; 
			}
		}
	}
	$summary_sql="Select IFNULL( sum(amount),0) as Cr_SB from receipt_voucher where voucher_date  between '".$from." 00:00:00' and '".$to." 23:59:59' and account_head='SB' ";
	if($summary_query=mysqli_query($connection,$summary_sql))
	{
		if(mysqli_num_rows($summary_query)>0)
		{ 
			if($summary_row=mysqli_fetch_array($summary_query)) 
			{
				$Cr_SB=$summary_row["Cr_SB"]; 
			}
		}
	}
	// ── Sales Quote: balance payments collected on SQ date ──────────────────────
	// Rule: Sales Quote section = money received on delivery (balance_cash / balance_gpay).
	// Advance already counted in JC Adv section above — do NOT add it here again.
	$Sales_Cash = 0; $Sales_SB = 0; $Sales_CA = 0; $Sales_DiscAmt = 0; $Sales_Credit = 0;
	$sq_sql = "SELECT * FROM sales_quotation_master
	           WHERE quotation_dt_tm BETWEEN '".$from." 00:00:00' AND '".$to." 23:59:59'
	           ORDER BY quotation_dt_tm ASC";
	if($sq_qry = mysqli_query($connection, $sq_sql)) {
		$sq_rows = mysqli_fetch_all($sq_qry, MYSQLI_ASSOC);
		$jc_types = [];
		if ($sq_jcs = implode(',', cp_int_list(implode(',', array_column($sq_rows, 'jobcard_nos'))))) {
			$jc_type_qry = mysqli_query($connection, "SELECT jobcard_no, customer_type FROM jobcard_master WHERE jobcard_no IN ($sq_jcs)");
			while ($jc_type_qry && $t = mysqli_fetch_assoc($jc_type_qry)) $jc_types[$t['jobcard_no']] = $t['customer_type'];
		}
		foreach ($sq_rows as $row) {
			$bal_cash = floatval($row['balance_cash']);
			$bal_gpay = floatval($row['balance_gpay']);
			$disc     = floatval($row['discount']);
			$approx   = floatval($row['approximate_amount']);

			// Balance collected at delivery
			if ($bal_cash > 0) $Sales_Cash += $bal_cash;
			if ($bal_gpay > 0) $Sales_SB   += $bal_gpay;
			$Sales_DiscAmt += $disc;

			// Customer type for credit calculation
			$customer_type = '';
			foreach (cp_int_list($row['jobcard_nos']) as $jc_no_s) {
				if (isset($jc_types[$jc_no_s])) { $customer_type = $jc_types[$jc_no_s]; break; }
			}
			if ($customer_type == 'Credit') $Sales_Credit += $approx - $disc;
		}
	}
/* 	$summary_sql="Select sum(balance_gpay) as Sales_CA  from sales_quotation_master where quotation_dt_tm BETWEEN '".$from." 00:00:00' and '".$to." 23:59:59' and balance_gpay>1999;";  
	file_put_contents("abcd.txt",$summary_sql);
	if($summary_query=mysqli_query($connection,$summary_sql))
	{
		if(mysqli_num_rows($summary_query)>0)
		{ 
			if($summary_row=mysqli_fetch_array($summary_query)) 
			{
				$Sales_CA=$summary_row["Sales_CA"]; 
			}
		}
	} */
	
	$Cr_TotAmt=$Cr_Cash+$Cr_SB+$Cr_CA;
	$Tot_Coll_Cash=$JC_Cash + $Sales_Cash + $GST_Sales_Cash;
	$Tot_Coll_CA=$Sales_CA + $GST_Sales_CA + $JC_CA;
	$Tot_Coll_SB=$Sales_SB + $GST_Sales_SB + $JC_SB;
 
	
	
	$Sales_TotAmt=$Sales_Cash+$Sales_CA+$Sales_SB+$Sales_Credit;
	$Grand_Total=$Tot_Coll_Cash+$Tot_Coll_CA+$Tot_Coll_SB+$Sales_Credit;

	// Reusable inline style snippets
	$icon_wrap = 'width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;';
	$card_s = 'background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:8px 12px;height:100%;';
	$title_s = 'font-size:0.9rem;font-weight:800;text-transform:uppercase;letter-spacing:0.5px;';
	$lbl_s = 'font-size:0.88rem;color:#6b7280;padding:2px 0;';
	$val_s = 'font-size:0.9rem;font-weight:700;color:#1e293b;text-align:right;padding:2px 0;';
	$tot_green = 'background:linear-gradient(90deg,#dcfce7,#bbf7d0);border-radius:6px;padding:4px 10px;margin-top:3px;display:flex;justify-content:space-between;align-items:center;';
	$tot_pink = 'background:linear-gradient(90deg,#fce7f3,#fbcfe8);border-radius:6px;padding:4px 10px;margin-top:3px;display:flex;justify-content:space-between;align-items:center;';
	$tot_lbl_s = 'font-size:0.88rem;font-weight:700;color:#16a34a;';
	$tot_val_s = 'font-size:0.95rem;font-weight:800;color:#dc2626;';
	$tot_lbl_pink = 'font-size:0.88rem;font-weight:700;color:#db2777;';

	$result.='<div class="row g-0" style="font-family:Inter,Segoe UI,sans-serif;">';

	// ── RECEIPTS ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'">';
	$result.='<div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">';
	$result.='<div style="'.$icon_wrap.'background:#ede9fe;"><span class="material-icons-round" style="color:#7c3aed;font-size:20px;">receipt_long</span></div>';
	$result.='<span style="'.$title_s.'color:#7c3aed;">Receipts</span>';
	$result.='</div>';
	$result.='<table width="100%" style="border-collapse:collapse;">';
	$result.='<tr><td style="'.$lbl_s.'">Cr Cash</td><td style="'.$val_s.'">'.ind_money($Cr_Cash,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Cr SB</td><td style="'.$val_s.'">'.ind_money($Cr_SB,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Cr CA</td><td style="'.$val_s.'">'.ind_money($Cr_CA,2).'</td></tr>';
	$result.='</table>';
	$result.='<div style="'.$tot_green.'"><span style="'.$tot_lbl_s.'">Total Amt</span><span style="'.$tot_val_s.'">'.ind_money($Cr_TotAmt,2).'</span></div>';
	$result.='</div></div>';

	// ── JOB CARD ADV. AMT ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'">';
	$result.='<div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">';
	$result.='<div style="'.$icon_wrap.'background:#dbeafe;"><span class="material-icons-round" style="color:#2563eb;font-size:20px;">credit_card</span></div>';
	$result.='<span style="'.$title_s.'color:#2563eb;">Job Card Adv. Amt</span>';
	$result.='</div>';
	$result.='<table width="100%" style="border-collapse:collapse;">';
	$result.='<tr><td style="'.$lbl_s.'">Cash</td><td style="'.$val_s.'">'.ind_money($JC_Cash,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">SB A/c</td><td style="'.$val_s.'">'.ind_money($JC_SB,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">CA A/c</td><td style="'.$val_s.'">'.ind_money($JC_CA,2).'</td></tr>';
	$result.='</table>';
	$result.='<div style="'.$tot_green.'"><span style="'.$tot_lbl_s.'">Total Amt</span><span style="'.$tot_val_s.'">'.ind_money($JC_TotAmt,2).'</span></div>';
	$result.='</div></div>';

	// ── SALES QUOTE ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'">';
	$result.='<div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">';
	$result.='<div style="'.$icon_wrap.'background:#dcfce7;"><span class="material-icons-round" style="color:#16a34a;font-size:20px;">format_quote</span></div>';
	$result.='<span style="'.$title_s.'color:#16a34a;">Sales Quote</span>';
	$result.='</div>';
	$result.='<table width="100%" style="border-collapse:collapse;">';
	$result.='<tr><td style="'.$lbl_s.'">Cash</td><td style="'.$val_s.'">'.ind_money($Sales_Cash,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">CA A/c</td><td style="'.$val_s.'">'.ind_money($Sales_CA,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">SB A/c</td><td style="'.$val_s.'">'.ind_money($Sales_SB,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Credit</td><td style="'.$val_s.'">'.ind_money($Sales_Credit,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Discount</td><td style="'.$val_s.'">'.ind_money($Sales_DiscAmt,2).'</td></tr>';
	$result.='</table>';
	$result.='<div style="'.$tot_green.'"><span style="'.$tot_lbl_s.'">Total Amt</span><span style="'.$tot_val_s.'">'.ind_money($Sales_TotAmt,2).'</span></div>';
	$result.='</div></div>';

	// ── TOTAL COLLECTION ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'">';
	$result.='<div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">';
	$result.='<div style="'.$icon_wrap.'background:#ffedd5;"><span class="material-icons-round" style="color:#ea580c;font-size:20px;">paid</span></div>';
	$result.='<span style="'.$title_s.'color:#ea580c;">Total Collection</span>';
	$result.='</div>';
	$result.='<table width="100%" style="border-collapse:collapse;">';
	$result.='<tr><td style="'.$lbl_s.'">Cash Total</td><td style="'.$val_s.'">'.ind_money($Tot_Coll_Cash,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">CA Total</td><td style="'.$val_s.'">'.ind_money($Tot_Coll_CA,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">SB Total</td><td style="'.$val_s.'">'.ind_money($Tot_Coll_SB,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Credit</td><td style="'.$val_s.'">'.ind_money($Sales_Credit,2).'</td></tr>';
	$result.='</table>';
	$result.='<div style="'.$tot_pink.'"><span style="'.$tot_lbl_pink.'">Grand Total</span><span style="'.$tot_val_s.'">'.ind_money($Grand_Total,2).'</span></div>';
	$result.='</div></div>';

	// ── GST SALES INVOICE ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'">';
	$result.='<div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">';
	$result.='<div style="'.$icon_wrap.'background:#cffafe;"><span class="material-icons-round" style="color:#0891b2;font-size:20px;">description</span></div>';
	$result.='<span style="'.$title_s.'color:#0891b2;">GST Sales Invoice</span>';
	$result.='</div>';
	$result.='<table width="100%" style="border-collapse:collapse;">';
	$result.='<tr><td style="'.$lbl_s.'">Invoice Count</td><td style="'.$val_s.'">'.ind_money($GST_Inv_Count,0,false).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Total Value</td><td style="'.$val_s.'">'.ind_money($GST_Total_Value,2).'</td></tr>';
	$result.='<tr><td style="'.$lbl_s.'">Total GST</td><td style="'.$val_s.'">'.ind_money($GST_Total_Tax,2).'</td></tr>';
	$result.='</table>';
	$result.='</div></div>';

	// ── BUTTONS + DECORATIVE ──
	$result.='<div class="col-6" style="padding:3px;">';
	$result.='<div style="'.$card_s.'display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;position:relative;overflow:hidden;border:1px dashed #d1d5db;">';
	$result.='<svg width="120" height="70" viewBox="0 0 140 90" style="opacity:0.55;">';
	$result.='<rect x="8" y="50" width="16" height="35" rx="3" fill="#c4b5fd"/>';
	$result.='<rect x="30" y="30" width="16" height="55" rx="3" fill="#93c5fd"/>';
	$result.='<rect x="52" y="40" width="16" height="45" rx="3" fill="#86efac"/>';
	$result.='<rect x="74" y="15" width="16" height="70" rx="3" fill="#fdba74"/>';
	$result.='<rect x="96" y="25" width="16" height="60" rx="3" fill="#67e8f9"/>';
	$result.='<circle cx="120" cy="30" r="18" fill="none" stroke="#c4b5fd" stroke-width="4"/>';
	$result.='<path d="M120 12 L120 30 L134 30" fill="none" stroke="#a78bfa" stroke-width="4" stroke-linecap="round"/>';
	$result.='</svg>';
	$result.='<div style="display:flex;gap:10px;">';
	$result.='<button type="button" class="btn" style="background:linear-gradient(135deg,#7c3aed,#a78bfa);color:#fff;font-size:0.85rem;padding:6px 20px;border-radius:20px;border:none;box-shadow:0 2px 8px rgba(124,58,237,0.3);" onclick="printSummaryDiv(\'printable_div\')"><span class="material-icons-round" style="font-size:16px;vertical-align:middle;margin-right:4px;">print</span>PRINT</button>';
	$result.='<button type="button" class="btn" style="background:#fff;color:#64748b;font-size:0.85rem;padding:6px 18px;border-radius:20px;border:1.5px solid #d1d5db;" onclick="fnSideMenu(1)"><span class="material-icons-round" style="font-size:16px;vertical-align:middle;margin-right:4px;">close</span>Close</button>';
	$result.='</div>';
	$result.='</div></div>';

	$result.='</div>';

	$result.='</div></div>';	
}
echo $result;
?>