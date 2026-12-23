<?php
session_start();
require __DIR__ . '/require_login.php';
include_once '../connect_db.php';
require_once __DIR__ . '/doc_links.php';
$result="";
if(isset($_GET['from']))
{
	$from = date("Y-m-d", strtotime($_GET['from']));
	$to = date("Y-m-d", strtotime($_GET['to']));
	// Some account codes carry a stray space, and postings were saved without it.
	$head_sql = "TRIM(achead)=TRIM('".mysqli_real_escape_string($connection, $_GET['achead'] ?? '')."')";
	$cell = fn($text) => '<td>'.htmlspecialchars((string)$text).'</td>';

	$prev_balance = 0.0;
	if($query=mysqli_query($connection, "SELECT SUM(amount) AS bal FROM journal_details WHERE dt<'$from' AND $head_sql"))
		$prev_balance = (float)(mysqli_fetch_assoc($query)['bal'] ?? 0);

	$rows = [];
	if($query=mysqli_query($connection, "SELECT * FROM journal_details WHERE dt BETWEEN '$from' AND '$to' AND $head_sql AND amount<>0 ORDER BY dt, id"))
		$rows = mysqli_fetch_all($query, MYSQLI_ASSOC);

	// link_key says which document made the entry: SQ_12, SI_34, JC_56, ADV_7_JC_89
	$links = [];
	foreach($rows as $n => $row)
	{
		$link = ['jc'=>[], 'sq'=>[], 'si'=>0];
		if(preg_match('/^SQ_(\d+)/', $row['link_key'] ?? '', $m)) $link['sq'][] = (int)$m[1];
		elseif(preg_match('/^SI_(\d+)/', $row['link_key'] ?? '', $m)) $link['si'] = (int)$m[1];
		elseif(preg_match('/JC_(\d+)/', $row['link_key'] ?? '', $m)) $link['jc'][] = (int)$m[1];
		$links[$n] = $link;
	}
	$sq_of_si = [];
	if($si_nos = implode(',', cp_int_list(array_column($links, 'si'))))
	{
		$query = mysqli_query($connection, "SELECT invoice_no, sale_quotation_nos FROM sales_invoice_master WHERE invoice_no IN ($si_nos)");
		while($query && $si = mysqli_fetch_assoc($query)) $sq_of_si[$si['invoice_no']] = cp_int_list($si['sale_quotation_nos']);
	}
	$all_sq = [];
	foreach($links as &$link)
	{
		if($link['si']) $link['sq'] = $sq_of_si[$link['si']] ?? [];
		$all_sq = array_merge($all_sq, $link['sq']);
	}
	unset($link);
	$jc_of_sq = [];
	if($sq_nos = implode(',', cp_int_list($all_sq)))
	{
		$query = mysqli_query($connection, "SELECT quotation_no, jobcard_nos FROM sales_quotation_master WHERE quotation_no IN ($sq_nos)");
		while($query && $sq = mysqli_fetch_assoc($query)) $jc_of_sq[$sq['quotation_no']] = cp_int_list($sq['jobcard_nos']);
	}

	$total_cr = max(0, $prev_balance);
	$total_dr = max(0, -$prev_balance);
	$total_amount = $prev_balance;
	$i = 1;
	$body = '';
	if($prev_balance != 0)
	{
		$body.='<tr><td>'.$i++.'</td><td></td><td>Previous Balance</td><td></td><td></td><td>Balance before '.date('d-m-Y', strtotime($from)).'</td>'
			.$cell($prev_balance<0 ? number_format(-$prev_balance,2,'.','') : '')
			.$cell($prev_balance>0 ? number_format($prev_balance,2,'.','') : '').'</tr>';
	}
	foreach($rows as $n => $row)
	{
		$link = $links[$n];
		foreach($link['sq'] as $sq_no) $link['jc'] = array_merge($link['jc'], $jc_of_sq[$sq_no] ?? []);
		$jc = implode(',', array_unique($link['jc']));
		$sq = implode(',', $link['sq']);
		$si = $link['si'];
		$desc = htmlspecialchars($row['description'] ?? '');
		if($si) $desc.=' <a class="m-1 noPrint" target="_blank" href="sale_invoice_print.php?si='.$si.'">Print</a>';
		elseif(count($link['sq'])===1) $desc.=' <a class="m-1 noPrint" target="_blank" href="bill_receipt.php?sq='.$sq.'">Print</a>';
		if($jc!=='') $desc.=' <a class="m-1 noPrint" href="javascript:void(0)" onclick="showJobCard(\''.$jc.'\',\''.$sq.'\',\''.($si ?: '').'\')">Show</a>';
		$amount = (float)$row['amount'];
		$body.='<tr><td>'.$i++.'</td><td>'.date('d-m-Y', strtotime($row['dt'])).'</td>'
			.$cell($row['contra_achead'])
			.$cell(str_replace(',', ', ', $jc)).$cell(str_replace(',', ', ', $sq))
			.'<td>'.$desc.'</td>'
			.$cell($amount<0 ? number_format(-$amount,2,'.','') : '')
			.$cell($amount>0 ? number_format($amount,2,'.','') : '').'</tr>';
		if($amount>0) $total_cr+=$amount; else $total_dr-=$amount;
		$total_amount+=$amount;
	}

	$box = fn($label,$value) => '<tr><td align="right" width="50%">'.$label.' : </td><td><div style="border:1px solid black;background-color:white;text-align:right;padding:2px;">'.$value.'</div></td></tr>';
	$result ='<div class="row"><div class="col-10" id="printable_div">';
	$result.='<table class="table table-bordered table-hover table-condensed table-striped" id="resultDetailTable">';
	$result.='<thead class="table-dark"><tr><th>SNo</th><th>DATE</th><th>ACHEAD</th><th>JC No</th><th>SQ No</th><th>DESCRIPTION</th><th>Dr</th><th>Cr</th></tr></thead>';
	$result.='<tbody>'.$body.'</tbody></table></div>';
	$result.='<div class="col-2 text-bg-light" style="border-left:1px inset #ccc;">';
	$result.='<div class="text-center bg-success text-white"><h5 class="mb-0">SUMMARY</h5></div>';
	$result.='<div id="card_1"><table width="100%">';
	$result.=$box('Total Dr', ind_money($total_dr,2).' Dr');
	$result.=$box('Total Cr', ind_money($total_cr,2).' Cr');
	$result.=$box('Amount', ind_money(abs($total_amount),2).($total_amount>0 ? ' Cr' : ' Dr'));
	$result.='</table></div>';
	$result.='<div class="col-12" style="padding:5px;"><br><center><button type="button" class="btn btn-primary btn-sm" onclick="printLedgerDiv(\'printable_div\')">PRINT</button><br><br>';
	$result.='<button type="button" class="btn btn-secondary btn-sm" onclick="fnSideMenu(1)">Close</button></center></div>';
	$result.='</div></div>';
}
echo $result;
