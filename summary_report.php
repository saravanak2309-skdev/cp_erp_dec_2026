<?php
session_start();
include_once "connect_db.php";
include_once "page_guard.php";
?>
<style>
.reportContent {
	margin-top: 20px !important;
	border: 0px solid #ccc;
	border-radius: 4px;
	min-height:550px;
}
.reportContent>.headerDiv {
	background-color:#2c3e6b;border-radius:5px;color:#fff;
}
</style>
<div class="bg_aliceblue p-3 m-1 pt-0 reportContent">
	<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center p-2 mb-3 headerDiv">
		<h4 class="mb-0" style="font-size:1rem;">Summary Report</h4>
	</div>
	<form>
		<div>
			<label for="fromDtTxt">From :</label>
			<input type="text" autocomplete="off" class="datepicker" id="fromDtTxt" name="fromDtTxt" placeholder="dd-MMM-yyyy" value="<?php echo date("d-m-Y");?>"/>
			<label for="toDtTxt">To : </label>
			<input type="text" autocomplete="off" class="datepicker" id="toDtTxt" name="toDtTxt" placeholder="dd-MMM-yyyy" value="<?php echo date("d-m-Y");?>"/>
			&nbsp;&nbsp;&nbsp;<button type="button" class="btn btn-sm btn-darkpurple" onclick="fnSearch()">Search</button>
		</div>
	</form>
	<div id="reportResultDiv" class="p-2 mt-3"></div>
</div>
<script>
$(document).ready(function() {
	SetUpBasics();
	$('.datepicker').removeClass('hasDatepicker').datepicker({
		<?php
			if($_SESSION["user_type"]=="OPERATOR")
			{
		?>
			minDate: -2,
		<?php
			}
			else if($_SESSION["user_type"]=="ACCOUNTANT")
			{
		?>
			minDate: -7,
		<?php
			}
		?>
		dateFormat: 'dd-mm-yy'
	});
});
function printSummaryDiv(divId) {
	var fromDt=$('#fromDtTxt').val();
	var toDt=$('#toDtTxt').val();

	var css='<style>';
	css+='*{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif;font-size:12px;}';
	css+='table.print-grid{width:100%;border-collapse:collapse;}';
	css+='table.print-grid td.card-cell{width:50%;padding:6px;vertical-align:top;}';
	css+='.p-card{border:1px solid #999;padding:8px 10px;}';
	css+='.p-card-title{font-size:13px;font-weight:bold;text-transform:uppercase;margin-bottom:4px;padding-bottom:3px;border-bottom:1px solid #ccc;}';
	css+='.p-card table{width:100%;border-collapse:collapse;}';
	css+='.p-card table td{padding:2px 0;font-size:12px;}';
	css+='.p-card table td.lbl{text-align:left;color:#333;}';
	css+='.p-card table td.val{text-align:right;font-weight:bold;color:#000;}';
	css+='.p-total{margin-top:4px;padding:4px 8px;border:1px solid #888;font-weight:bold;font-size:12px;}';
	css+='.p-total-row{display:table;width:100%;}';
	css+='.p-total-lbl{display:table-cell;text-align:left;}';
	css+='.p-total-val{display:table-cell;text-align:right;}';
	css+='</style>';

	var header=css;
	header+='<div style="text-align:center;margin-bottom:8px;">';
	header+='<div style="font-size:16px;font-weight:bold;">CITIZEN PRINTS</div>';
	header+='<div style="font-size:14px;font-weight:bold;">VADAPALANI, CHENNAI - 600026, TAMILNADU</div>';
	header+='<div style="font-size:14px;font-weight:bold;">SUMMARY REPORTS</div>';
	header+='<div style="font-size:13px;font-weight:bold;">For Period : '+fromDt+' - '+toDt+'</div>';
	header+='</div><hr style="border:none;border-bottom:3px solid black;margin-bottom:8px;">';

	var cards = $('#'+divId).find('.col-6');
	var body = '<table class="print-grid">';

	for(var i=0; i<cards.length; i+=2){
		body+='<tr>';
		for(var j=i; j<i+2 && j<cards.length; j++){
			var $card = $(cards[j]);
			var $inner = $card.find('div').first();
			var titleEl = $inner.find('span[style*="uppercase"]');
			var title = titleEl.length ? titleEl.text().trim() : '';
			var $table = $inner.find('table');
			var $totalDiv = $inner.find('div[style*="gradient"]');

			if(!title && !$table.length){
				body+='<td class="card-cell"></td>';
				continue;
			}

			body+='<td class="card-cell"><div class="p-card">';
			if(title) body+='<div class="p-card-title">'+title+'</div>';
			if($table.length){
				body+='<table>';
				$table.find('tr').each(function(){
					var lbl = $(this).find('td').eq(0).text().trim();
					var val = $(this).find('td').eq(1).text().trim();
					body+='<tr><td class="lbl">'+lbl+'</td><td class="val">'+val+'</td></tr>';
				});
				body+='</table>';
			}
			if($totalDiv.length){
				var totLbl = $totalDiv.find('span').eq(0).text().trim();
				var totVal = $totalDiv.find('span').eq(1).text().trim();
				body+='<div class="p-total"><div class="p-total-row"><span class="p-total-lbl">'+totLbl+'</span><span class="p-total-val">'+totVal+'</span></div></div>';
			}
			body+='</div></td>';
		}
		body+='</tr>';
	}
	body+='</table>';

	var data='<div>'+header+body+'</div>';
	printDiv(data);
}
function fnSearch()
{
	var from = $('#fromDtTxt').val();
	var to = $('#toDtTxt').val();
	if (!from || !to) {
		toastr.error("Please select both dates.");
		return;
	}
	if (!validReportRange(from, to)) return;
	$('#reportResultDiv').html('<div style="text-align:center;padding:20px;color:#64748b;">Loading...</div>');
	$.ajax({
		type: "POST",
		url: "api/get_summary_report.php?v="+Date.now(),
		cache: false,
		data:{"from":from,"to":to},
		success: function (response) {
			if(response != "") {
				$('#reportResultDiv').html(response);
			} else {
				toastr.error("Failed to get details!!!");
			}
		}
	});
}
</script>