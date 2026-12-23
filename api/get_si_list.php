<?php
/**
 * api/get_si_list.php — UPDATED
 * Actions cell converted to three-dot dropdown menu (same pattern as get_jobcard_list.php / get_sq_list.php).
 */

session_start();
require __DIR__ . '/require_login.php';
include_once "../connect_db.php";
require_once __DIR__ . '/list_filters.php';

$customer_code_txt = $_POST["customer_code_txt"] ?? 'all';
$pay_mode_txt      = $_POST["pay_mode_txt"]      ?? 'all';
$sess_user_type    = $_SESSION['user_type'] ?? '';
[$from, $to]       = cp_filter_dates($_POST['dt'] ?? '');

$rows = $quotes = [];
if ($stmt = $connection->query("SELECT * FROM sales_invoice_master WHERE invoice_dt_tm BETWEEN '$from 00:00:00' AND '$to 23:59:59' AND "
        . cp_filter_user_sql($connection, $_POST["user_name_txt"] ?? 'all'))) $rows = $stmt->fetch_all(MYSQLI_ASSOC);
if ($all_sq = implode(',', cp_int_list(implode(',', array_column($rows, 'sale_quotation_nos'))))) {
    $sq_qry = $connection->query("SELECT * FROM sales_quotation_master WHERE quotation_no IN ($all_sq)");
    while ($sq_qry && $q = $sq_qry->fetch_assoc()) $quotes[$q['quotation_no']] = $q;
}
$cards = cp_jobcards($connection, array_column($quotes, 'jobcard_nos'));

/* ── CSS only (script lives in dashboard.php — reuses .jc-action-wrap / .jc-dot-btn / .jc-drop-menu) ──────────────*/
$result  = '
<style>
.jc-action-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.jc-dot-btn {
    background: #334155;
    border: none;
    border-radius: 8px;
    color: #fff;
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1.4rem;
    font-weight: 900;
    transition: background 0.15s;
    line-height: 1;
    padding: 0;
    user-select: none;
}
.jc-dot-btn:hover {
    background: #4f46e5;
}
.jc-drop-menu {
    display: none;
    position: fixed;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 8px 32px rgba(15,23,42,0.22);
    z-index: 99999;
    min-width: 180px;
    overflow: hidden;
}
.jc-drop-menu.open {
    display: block;
}
.jc-drop-menu a,
.jc-drop-menu button {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 9px 16px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #1e293b;
    background: none;
    border: none;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    text-decoration: none;
    text-align: left;
    transition: background 0.12s;
    box-sizing: border-box;
    font-family: inherit;
    line-height: 1.3;
}
.jc-drop-menu a:last-child,
.jc-drop-menu button:last-child { border-bottom: none; }
.jc-drop-menu a:hover,
.jc-drop-menu button:hover { background: #f1f5f9; }
.jc-drop-menu .dm-print  { color: #4f46e5; }
.jc-drop-menu .dm-edit   { color: #d97706; }
.jc-drop-menu .dm-prog   { color: #f59e0b; }
.jc-drop-menu .dm-done   { color: #059669; }
.jc-drop-menu .dm-check  { color: #0891b2; }
.jc-drop-menu .dm-markpd { color: #16a34a; }
.jc-drop-menu .dm-void   { color: #dc2626; }
.jc-drop-menu .dm-voided { color: #94a3b8; font-style:italic; }
.jc-drop-menu .dm-disabled {
    color: #94a3b8 !important;
    cursor: not-allowed !important;
    pointer-events: none;
    background: #f8fafc !important;
}
#siDiv,
#siDiv .dataTables_wrapper,
.cp-table-section {
    overflow: visible !important;
}
</style>
';

/* ── Table header ───────────────────────────────────────────── */
$result .= '<table class="table table-hover" id="siTable" style="width:100%;">';
$result .= '<thead style="background:#1e293b;">';
$th = 'style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;"';
$result .= '<tr style="background:#1e293b;">
    <th '.$th.'>S.NO</th>
    <th '.$th.'>INV NO</th>
    <th '.$th.' style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;white-space:nowrap;">DATE</th>
    <th '.$th.'>SQ NOS</th>
    <th '.$th.'>JC NOS</th>
    <th '.$th.'>CUSTOMER</th>
    <th '.$th.'>AMOUNT</th>
    <th '.$th.'>PAYMODE</th>
    <th '.$th.'>USER</th>
    <th '.$th.'>ACTIONS</th>
</tr>';
$result .= '<tr style="background:#334155;">
    <th style="padding:4px;"></th>
    <th style="padding:4px;"><input type="text" placeholder="Search Inv..." style="padding:4px 8px;border:1px solid #cbd5e1;border-radius:4px;font-size:0.8rem;" /></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
    <th style="padding:4px;"></th>
</tr>';
$result .= '</thead><tbody>';
$si_sno = 0;

foreach ($rows as $row) {

    /* ── Reset per-row variables ── */
    $jcnos            = "";
    $sq_nos           = $row["sale_quotation_nos"];
    $si_customer_code = $row["customer_code"];
    $Paymode          = "";
    $customer_type    = "";
    $customer_code    = "";
    $customer_name    = "";
    $customer_addr1   = "";
    $customer_addr2   = "";
    $customer_city    = "";
    $customer_mobile_no = "";
    $customer_gst_no  = "";
    $customer_details = "";
    $valid_customer   = 1; // must initialise BEFORE any filtering below

    /* ── Resolve SQ → JC chain ── */
    $modes = [];
    $jc_list = [];
    if (!empty($sq_nos)) {
        foreach (cp_int_list($sq_nos) as $sq_no) {
            if (!isset($quotes[$sq_no])) continue;
            $sq_jcs   = cp_int_list($quotes[$sq_no]['jobcard_nos']);
            $jc_list  = array_merge($jc_list, $sq_jcs);
            $sq_cards = array_values(array_intersect_key($cards, array_flip($sq_jcs)));
            $modes    = array_unique(array_merge($modes, cp_quote_paymodes($quotes[$sq_no], $sq_cards)));
            if ($customer_type === '' && $sq_cards) {
                $customer_type = $sq_cards[0]["customer_type"] ?? '';
                $customer_code = $sq_cards[0]["customer_code"] ?? '';
                $customer_name = $sq_cards[0]["customer_name"] ?? '';
            }
        }
        $jcnos   = implode(',', array_unique($jc_list));
        $Paymode = implode(", ", $modes);
    } elseif (!empty($si_customer_code)) {
        // Credit-only invoice (no JC chain)
        $customer_type = "Credit";
        $customer_code = $si_customer_code;
        $Paymode       = "Credit";
        $modes         = ["Credit"];
        $cus_sql = "SELECT customer_name FROM customer_master WHERE customer_code='"
                 . $connection->real_escape_string($si_customer_code) . "';";
        if ($cus_qry = mysqli_query($connection, $cus_sql)) {
            if ($cus_row = mysqli_fetch_array($cus_qry)) {
                $customer_name = $cus_row["customer_name"];
            }
        }

    }

    $valid_customer = cp_filter_customer($customer_code_txt, $customer_type, $customer_code) && cp_filter_paymode($pay_mode_txt, $modes);
    /* ── Render row ── */
    if ($valid_customer) {
        $si_sno++;
        $sino = (int)$row["invoice_no"];

        $result .= '<tr data-id="' . $row["invoice_no"] . '">';
        $result .= '<td style="text-align:center;font-weight:600;font-size:0.82rem;">' . $si_sno . '</td>';
        $result .= '<td>' . $row["invoice_no"] . '</td>';
        $result .= '<td>' . date("d-m-Y", strtotime($row["invoice_dt_tm"])) . '</td>';
        $result .= '<td>' . htmlspecialchars(str_replace(',', ', ', $row["sale_quotation_nos"] ?? '')) . '</td>';
        $result .= '<td>' . str_replace(',', ', ', $jcnos) . '</td>';
        $result .= '<td><span class="bold-customer">' . htmlspecialchars($customer_name) . '</span></td>';
        $result .= '<td><span class="bold-amount">' . htmlspecialchars($row["net_total"]) . '</span></td>';
        $result .= '<td>' . htmlspecialchars($Paymode) . '</td>';
        $result .= '<td>' . htmlspecialchars($row["created_by"]) . '</td>';

        // ── Actions cell ──
        $is_admin_si = ($sess_user_type == 'ADMIN' || $sess_user_type == 'SUPERADMIN');
        $result .= '<td style="text-align:center;vertical-align:middle;">';
        if (empty($si_customer_code)) {
            if ($is_admin_si) {
                // ── ADMIN: 3-dot dropdown ──
                $result .= '<div class="jc-action-wrap">';
                $result .= '<button class="jc-dot-btn" type="button" title="Actions" data-sino="' . $sino . '">&#8942;</button>';
                $result .= '<div class="jc-drop-menu">';

                $result .= '<a class="dm-print" target="_blank" href="sale_invoice_print.php?si=' . $sino . '">'
                         . '<span class="material-icons-round" style="font-size:15px;">print</span> Print</a>';

                $result .= '<button class="dm-prog" onclick="showJobCard(\'' . addslashes($jcnos) . '\',\'' . addslashes($row["sale_quotation_nos"]) . '\',' . $sino . ')">'
                         . '<span class="material-icons-round" style="font-size:15px;">visibility</span> Show</button>';

                $result .= '</div></div>';
            } else {
                // ── Non-admin: inline buttons ──
                $result .= '<a class="btn btn-sm btn-primary m-1" target="_blank" href="sale_invoice_print.php?si=' . $sino . '">Print</a>';
                $result .= '<a class="btn btn-sm btn-warning m-1" onclick="showJobCard(\'' . addslashes($jcnos) . '\',\'' . addslashes($row["sale_quotation_nos"]) . '\',' . $sino . ')">Show</a>';
            }
        }
        $result .= '</td>';

        $result .= '</tr>';
    }
}

$result .= '</tbody></table>';
echo $result;
?>