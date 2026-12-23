<?php
/**
 * api/get_jobcard_list.php  — UPDATED
 * Actions cell converted to three-dot dropdown menu.
 */

session_start();
require __DIR__ . '/require_login.php';
include_once "../connect_db.php";
require_once __DIR__ . '/list_filters.php';

$result=""; 

$dt_range     = $_POST['dt'] ?? '';
$status_txt   = $_POST["status_txt"] ?? 'all';

$customer_code_txt = $_POST["customer_code_txt"] ?? 'all';
$pay_mode_txt      = $_POST["pay_mode_txt"] ?? 'all';
$sess_user_type    = $_SESSION['user_type'] ?? '';

$sql = "SELECT * FROM jobcard_master WHERE " . cp_filter_user_sql($connection, $_POST["user_name_txt"] ?? 'all');
if ($dt_range == "ALL_OPEN_JC") {
    $sql .= " and job_card_closed=0"; // every open job card, whatever its date
} else {
    [$from, $to] = cp_filter_dates($dt_range);
    $sql .= " and jobcard_date between '$from' and '$to'";
    if ($status_txt == "void")
        $sql .= " and void_job_card=1";
    elseif ($status_txt === "0" || $status_txt === "1")
        $sql .= " and job_card_closed=" . $status_txt . " and (void_job_card=0 or void_job_card is null)";
}

$sql = rtrim(trim($sql), ';');
$sql = "SELECT jm_sub.*, IF(pqc.id IS NOT NULL, 1, 0) AS is_qr_pending,
               COALESCE(pqc.ext_transaction_id, '') AS pending_ext_txn_id
        FROM ($sql) jm_sub
        LEFT JOIN pending_qr_closures pqc
            ON pqc.status = 'PENDING'
           AND (
               pqc.jobcard_no = jm_sub.jobcard_no
               OR FIND_IN_SET(jm_sub.jobcard_no, COALESCE(pqc.jobcard_nos, ''))
           )";

$rows = [];
if ($stmt = $connection->query($sql)) $rows = $stmt->fetch_all(MYSQLI_ASSOC);
$qr_kinds = cp_qr_kinds($connection, array_column($rows, 'jobcard_no'));
$sq_map = cp_quotes_by_jobcard($connection, array_column(array_filter($rows, fn($r) => $r['job_card_closed'] == 1), 'jobcard_no'));
$result = "";

// ── CSS only (no script here — script lives in dashboard.php) ──────────────
$result .= '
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
#jobcardDiv,
#jobcardDiv .dataTables_wrapper,
.cp-table-section {
    overflow: visible !important;
}
</style>
';

$result .= '<table class="table table-hover" id="jobcardTable">';
$result .= '<thead style="background:#1e293b;">';
$result .= '<tr style="background:#1e293b;">
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">S.NO</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">JC NO</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;white-space:nowrap;">DATE</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">CUSTOMER</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">USER</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">TIME</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">VALUE</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">ADVANCE</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">PAY MODE</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">TYPE</th>
    <th style="color:#fff;font-weight:800;text-transform:uppercase;font-size:0.78rem;letter-spacing:0.5px;">ACTIONS</th>
</tr>';
$result .= '<tr style="background:#334155;">
    <th style="padding:4px;"></th>
    <th style="padding:4px;"><input type="text" placeholder="Search JC..." style="padding:4px 8px;border:1px solid #cbd5e1;border-radius:4px;font-size:0.8rem;" /></th>
    <th style="padding:4px;"></th>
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
$sno = 0;
foreach ($rows as $row)
{
    $td_str       = "<td style='text-align:center;'>";
    $highlightCSS = "";
    $customer_type = $row["customer_type"];

    if ($customer_type == "Credit") {
        $td_str       = '<td class="highlight" style="text-align:center;">';
        $highlightCSS = ' class="highlight"';
    }

    $row_style = '';
    if (!empty($row['is_qr_pending']) && $row['job_card_closed'] == 0) {
        $row_style = ' style="background-color:#fff3cd;"';
    } elseif ($row['job_card_closed'] == 1 && ($sess_user_type == "ADMIN" || $sess_user_type == "SUPERADMIN")) {
        $row_style = ' style="background-color:#dcfce7;"';
    }

    $modes = array_keys(array_filter([
        'Cash'   => $row["advance_cash"] > 0,
        'Online' => $row["advance_gpay"] > 0,
        'Credit' => $row["customer_code"] != "",
    ]));
    $Paymode = implode(",", $modes);
    $valid_customer = cp_filter_customer($customer_code_txt, $customer_type, $row["customer_code"])
                   && cp_filter_paymode($pay_mode_txt, $modes);

    if ($valid_customer)
    {
        $customer_name = $row["customer_name"];
        if ($row["customer_type"] != "Credit") {
            if ($customer_name == "")
                $customer_name = $row["customer_type"];
            else
                $customer_name = $row["customer_type"] . "-" . $customer_name;
            $customer_mobile_no = $row["customer_mobile_no"];
            if ($customer_mobile_no != "")
                $customer_name .= " - " . $customer_mobile_no;
        }

        $raw_customer_name   = cp_js_attr($row["customer_name"]);
        $raw_customer_mobile = cp_js_attr($row["customer_mobile_no"]);

        $sno++;
        $jc_status = '';
        if ($row['void_job_card'] == 1) {
            $jc_status = 'void';
        } else if ($row['job_work_completed'] || $row['job_card_closed']) {
            $jc_status = 'completed';
        } else {
            $jc_status = 'in-progress';
        }
        $result .= '<tr data-id="' . $row["jobcard_no"] . '" data-status="' . $jc_status . '"' . $row_style . '>';
        $result .= '<td style="text-align:center;font-weight:600;font-size:0.82rem;">' . $sno . '</td>';

        // QR badge
        $qr_pending_badge = '';
        if (!empty($row['is_qr_pending']) && $row['job_card_closed'] == 0) {
            $qr_pending_badge = '<br><span class="cp-awaiting-qr" style="display:inline-block;background:#ff9800;color:#000;'
                              . 'border-radius:4px;padding:1px 6px;font-size:0.68rem;font-weight:600;">'
                              . '⏳ Awaiting Payment</span>';
        }

        // Status badge
        $status_badge = '';
        if ($jc_status == 'completed') {
            $status_badge = '<br><span style="display:inline-block;background:#dcfce7;color:#166534;'
                          . 'border-radius:4px;padding:1px 8px;font-size:0.68rem;font-weight:700;">'
                          . '● Completed</span>';
        } elseif ($jc_status == 'in-progress') {
            $status_badge = '<br><span style="display:inline-block;background:#fff7ed;color:#c2410c;'
                          . 'border-radius:4px;padding:1px 8px;font-size:0.68rem;font-weight:700;">'
                          . '● In Progress</span>';
        } elseif ($jc_status == 'void') {
            $status_badge = '<br><span style="display:inline-block;background:#fee2e2;color:#dc2626;'
                          . 'border-radius:4px;padding:1px 8px;font-size:0.68rem;font-weight:700;">'
                          . '● Void</span>';
        }

        // JC No cell
        if ($row["job_card_closed"] == 0)
            $result .= '<td ' . $highlightCSS . ' style="text-align:center;">'
                     . '<input type="checkbox" class="form-check-input select_jcs"'
                     . ' value="' . $row["jobcard_no"] . '"'
                     . ' customer_type="' . $row["customer_type"] . '"'
                     . ' customer_name="' . htmlspecialchars($row["customer_name"] ?? '', ENT_QUOTES) . '"'
                     . ' job_completed="' . $row["job_work_completed"] . '"/> '
                     . '<strong style="font-size:0.88rem;color:#1565c0;">' . $row["jobcard_no"] . '</strong>'
                     . $qr_pending_badge . $status_badge . '</td>';
        else
            $result .= '<td ' . $highlightCSS . ' style="text-align:center;">'
                     . '<strong style="font-size:0.88rem;color:#1565c0;">' . $row["jobcard_no"] . '</strong>'
                     . (isset($sq_map[(int)$row["jobcard_no"]]) ? '<br><small style="font-weight:700;color:#475569;">SQ ' . $sq_map[(int)$row["jobcard_no"]]['quotation_no'] . '</small>' : '')
                     . $status_badge . '</td>';

        $result .= '<td style="text-align:center;white-space:nowrap;">' . date("d-m-Y", strtotime($row["jobcard_date"])) . '</td>';
        $result .= '<td ' . $highlightCSS . ' style="font-weight:600;font-size:0.85rem;text-align:center;">' . htmlspecialchars($customer_name ?? '') . '</td>';
        $result .= $td_str . $row["created_by"] . '</td>';
        $result .= $td_str . date("h:i:s", strtotime($row["created_dt_tm"])) . '</td>';
        $result .= $td_str . '<span style="font-weight:700;font-size:0.88rem;">' . $row["approximate_amount"] . '</span></td>';
        $result .= $td_str . '<span style="font-weight:700;font-size:0.88rem;color:#198754;">' . $row["advance_amount"] . '</span></td>';
        $result .= $td_str . $Paymode . (isset($qr_kinds[(int)$row["jobcard_no"]]) ? '<br>' . cp_qr_badge($qr_kinds[(int)$row["jobcard_no"]]) : '') . '</td>';

        $highlightCSS2 = "";
        if ($customer_type == "Credit") $highlightCSS2 = ' class="highlight"';
        $result .= '<td ' . $highlightCSS2 . ' style="text-align:center;">' . $row["customer_type"] . '</td>';

        // ── Actions cell ────────────────────────────────────────────────────
        $jcno = intval($row["jobcard_no"]);
        $is_admin = ($sess_user_type == "ADMIN" || $sess_user_type == "SUPERADMIN");

        $result .= '<td style="text-align:center;vertical-align:middle;">';

        if ($is_admin) {
            // ── ADMIN: 3-dot dropdown ──
            $result .= '<div class="jc-action-wrap">';
            $result .= '<button class="jc-dot-btn" type="button" title="Actions" data-jcno="' . $jcno . '">&#8942;</button>';
            $result .= '<div class="jc-drop-menu">';

            $result .= '<a class="dm-print" href="jc_print_out.php?jc=' . $jcno . '" target="_blank">'
                     . '<span class="material-icons-round" style="font-size:15px;">print</span> Print</a>';

            if (!$row['void_job_card']) {
                $result .= '<button class="dm-edit" onclick="editJobCard(' . $jcno . ')">'
                         . '<span class="material-icons-round" style="font-size:15px;">edit</span> Edit</button>';
            }

            if ($jc_status === 'completed') {
                $result .= '<button class="dm-done dm-disabled">'
                         . '<span class="material-icons-round" style="font-size:15px;">check_circle</span> Completed</button>';
            } else if (!$row['void_job_card']) {
                if ($customer_type == "WalkIn") {
                    $result .= '<button class="dm-prog" onclick="fnCompletePopUp(' . $jcno . ')">'
                             . '<span class="material-icons-round" style="font-size:15px;">pending</span> In Progress</button>';
                } else {
                    $result .= '<button class="dm-prog" onclick="fnDesignUploadPopUp('
                             . $jcno . ',' . $raw_customer_name . ',' . $raw_customer_mobile . ')">'
                             . '<span class="material-icons-round" style="font-size:15px;">pending</span> In Progress</button>';
                }
            }

            if (!empty($row['is_qr_pending']) && $row['job_card_closed'] == 0) {
                $pending_ext = addslashes($row['pending_ext_txn_id']);
                $gpay_amt    = number_format(floatval($row['advance_gpay']), 2, '.', '');
                $result .= '<button class="dm-check" id="qrCheckBtn_' . $jcno . '"'
                         . ' onclick="fnCheckQRPayment(' . $jcno . ', \'' . $pending_ext . '\')">'
                         . '<span class="material-icons-round" style="font-size:15px;">qr_code_scanner</span> Check Payment</button>';
                $result .= '<button class="dm-markpd" id="qrMarkBtn_' . $jcno . '"'
                         . ' onclick="fnForceMarkQRPaid(' . $jcno . ', \'' . $pending_ext . '\', \'' . $gpay_amt . '\')">'
                         . '<span class="material-icons-round" style="font-size:15px;">verified</span> Mark Paid</button>';
            }

            if ($row['void_job_card']) {
                $result .= '<button class="dm-voided dm-disabled">'
                         . '<span class="material-icons-round" style="font-size:15px;">block</span> Voided</button>';
            } elseif (!$row["job_card_closed"]) {
                $result .= '<button class="dm-void" onclick="fnMarkVoid(' . $jcno . ')">'
                         . '<span class="material-icons-round" style="font-size:15px;">block</span> Void</button>';
            }

            $result .= '</div></div>';
        } else {
            // ── Non-admin: inline buttons ──
            $result .= '<a class="btn btn-sm btn-primary m-1" target="_blank" href="jc_print_out.php?jc=' . $jcno . '">Print</a>';

            if (!$row['void_job_card']) {
                if (!$row["job_work_completed"] && !$row["job_card_closed"]) {
                    if (date("Y-m-d", strtotime($row["jobcard_date"])) == date("Y-m-d")) {
                        $result .= '<a class="btn btn-sm btn-warning m-1" onclick="editJobCard(' . $jcno . ')">Edit</a>';
                    }
                }
            }

            if ($jc_status === 'completed') {
                $result .= '<span class="btn btn-sm btn-success m-1 disabled">Completed</span>';
            } else if (!$row['void_job_card']) {
                if ($customer_type == "WalkIn") {
                    $result .= '<button type="button" class="btn btn-warning btn-sm m-1" onclick="fnCompletePopUp(' . $jcno . ')">In Progress</button>';
                } else {
                    $result .= '<button type="button" class="btn btn-warning btn-sm m-1" onclick="fnDesignUploadPopUp('
                             . $jcno . ',' . $raw_customer_name . ',' . $raw_customer_mobile . ')">In Progress</button>';
                }
            }

            if (!empty($row['is_qr_pending']) && $row['job_card_closed'] == 0) {
                $pending_ext = addslashes($row['pending_ext_txn_id']);
                $gpay_amt    = number_format(floatval($row['advance_gpay']), 2, '.', '');
                $result .= '<button type="button" class="btn btn-info btn-sm m-1" id="qrCheckBtn_' . $jcno . '"'
                         . ' onclick="fnCheckQRPayment(' . $jcno . ', \'' . $pending_ext . '\')">Check Payment</button>';
                $result .= '<button type="button" class="btn btn-success btn-sm m-1" id="qrMarkBtn_' . $jcno . '"'
                         . ' onclick="fnForceMarkQRPaid(' . $jcno . ', \'' . $pending_ext . '\', \'' . $gpay_amt . '\')">Mark Paid</button>';
            }

            if ($row['void_job_card']) {
                $result .= '<span class="btn btn-sm btn-secondary m-1 disabled">Voided</span>';
            } elseif (!$row["job_card_closed"] && !$row["job_work_completed"]) {
                $result .= '<button type="button" class="btn btn-info btn-sm m-1" onclick="fnMarkVoid(' . $jcno . ')">Void</button>';
            }
        }

        $result .= '</td>';
        $result .= '</tr>';
    }
}

$result .= "</tbody></table>";
echo $result;
