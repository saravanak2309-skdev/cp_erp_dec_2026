<?php
/**
 * force_mark_qr_paid.php
 *
 * Staff mark a QR payment as received:
 *   - a bank QR whose payment is in the bank account but still shows PENDING here, or
 *   - the manual (fixed) QR, which the bank never reports on: manual=1 records the payment itself.
 * If the Job Card is on hold for this payment it is converted to a Sales Quote.
 *
 * POST { ext_transaction_id | manual=1 + amount, jobcard_no, payment_source, customer_name, reference }
 * Returns JSON { status, transaction_id, converted_sq, message }
 */
mysqli_report(MYSQLI_REPORT_OFF);
session_start();
require __DIR__ . '/require_login.php';
header('Content-Type: application/json');

include_once __DIR__ . '/../connect_db.php';
include_once __DIR__ . '/canara_bank_lib.php';
require_once __DIR__ . '/doc_links.php';
fn_ensure_pending_qr_table($connection);
cb_ensure_table($connection);

function fmqp_reply($status, $message, $extra = []) {
    echo json_encode(['status' => $status, 'message' => $message] + $extra + ['converted_sq' => null]);
    exit;
}

/** The first $max characters. Not mb_substr: PHP's mbstring extension is missing on some servers. */
function fmqp_cut($text, $max) {
    return preg_match('/^.{0,' . $max . '}/us', trim((string)$text), $m) ? $m[0] : '';
}

$esc    = fn($v) => mysqli_real_escape_string($connection, (string)$v);
$ext_id = trim($_POST['ext_transaction_id'] ?? '');
$jclist = implode(',', cp_int_list($_POST['jobcard_no'] ?? '')); // one payment can cover several Job Cards
$jcno   = intval($jclist);
$manual = !empty($_POST['manual']);
$amount = round(floatval($_POST['amount'] ?? 0), 2);
$source = in_array($_POST['payment_source'] ?? '', ['JC', 'SQ'], true) ? $_POST['payment_source'] : '';
$ref    = $esc(fmqp_cut($_POST['reference'] ?? '', 50));
$user   = $_SESSION['user_name'];
$marker = $esc('MANUAL_OVERRIDE_' . $user);
$now    = date('Y-m-d H:i:s');

// ── 1. The Job Card on hold for this payment, if any ─────────────────────────
$parked = null;
if ($jcno > 0) {
    $qry = mysqli_query($connection, "SELECT * FROM pending_qr_closures WHERE jobcard_no=$jcno AND status='PENDING' LIMIT 1");
    $parked = $qry ? mysqli_fetch_assoc($qry) : null;
}
if ($ext_id === '' && !$manual) {
    if (!$parked) fmqp_reply('error', 'No QR payment was found to mark as paid.');
    $ext_id = $parked['ext_transaction_id'] ?? '';
    if ($ext_id === '') { // put on hold without a bank QR: record the payment itself
        $manual = true;
        $source = 'SQ';
        $jclist = $parked['jobcard_nos'] ?: strval($parked['jobcard_no']);
        $amount = round(floatval($parked['balance_gpay']), 2);
    }
}

// ── 2. Record the payment ────────────────────────────────────────────────────
if ($manual) {
    if ($amount <= 0) fmqp_reply('error', 'Enter the amount received first.');
    if ($jcno > 0 && $source !== '') {
        $qry = mysqli_query($connection, "SELECT amount FROM canara_transactions
            WHERE jobcard_no='$jclist' AND payment_source='$source' AND status='SUCCESS' LIMIT 1");
        if ($qry && $row = mysqli_fetch_assoc($qry))
            fmqp_reply('error', "Job Card $jclist already has a payment of ₹" . number_format($row['amount'], 2) . ' recorded.');
    }
    $ext_id = 'MANUAL' . date('YmdHis') . bin2hex(random_bytes(4));
    $saved = mysqli_query($connection, "INSERT INTO canara_transactions
        (ext_transaction_id, jobcard_no, payment_source, amount, status, customer_name, rrn, txn_id, created_at, updated_at, paid_at)
        VALUES ('$ext_id', " . ($jcno > 0 ? "'$jclist'" : 'NULL') . ', ' . ($source ? "'$source'" : 'NULL') . ", $amount, 'SUCCESS',
                NULLIF('" . $esc(fmqp_cut($_POST['customer_name'] ?? '', 100)) . "',''), NULLIF('$ref',''), '$marker', '$now', '$now', '$now')");
    if (!$saved) fmqp_reply('error', 'The payment could not be saved. Please try again.');
} else {
    $safe_ext = $esc($ext_id);
    $qry = mysqli_query($connection, "SELECT jobcard_no, payment_source FROM canara_transactions WHERE ext_transaction_id='$safe_ext' LIMIT 1");
    if (!$qry || !($txn = mysqli_fetch_assoc($qry))) fmqp_reply('error', 'This QR payment was not found.');
    if ($jcno <= 0) $jcno = intval($txn['jobcard_no']);
    $source = $txn['payment_source'] ?? '';
    mysqli_query($connection, "UPDATE canara_transactions
        SET status='SUCCESS', paid_at=COALESCE(paid_at,'$now'), updated_at='$now',
            txn_id=COALESCE(NULLIF(txn_id,''),'$marker'), rrn=COALESCE(NULLIF(rrn,''),NULLIF('$ref',''))
        WHERE ext_transaction_id='$safe_ext' AND status<>'SUCCESS'");
    cb_settle_advance($connection, $ext_id);
}
log_this("force_mark_qr_paid: ext_id=$ext_id JC=$jcno marked SUCCESS by $user");

// ── 3. Convert the Job Card if it was on hold (an advance does not close it) ─
if ($parked === null && $jcno > 0) {
    $qry = mysqli_query($connection, "SELECT * FROM pending_qr_closures WHERE jobcard_no=$jcno AND status='PENDING' LIMIT 1");
    $parked = $qry ? mysqli_fetch_assoc($qry) : null;
}
$done = ['transaction_id' => $ext_id];
// The cash / online split was changed after the hold: its saved figures are out of date, so the open screen converts it
$changed = $parked && $manual && abs($amount - floatval($parked['balance_gpay'])) > 0.009;
if (!$parked || $source === 'JC' || $changed) {
    fmqp_reply('success', $jcno > 0 ? "Payment marked as received for Job Card $jclist." : 'Payment marked as received.', $done);
}
$jcnos = $parked['jobcard_nos'] ?: strval($parked['jobcard_no']); // several Job Cards can be closed together
$sq = fn_convert_jc_to_sq($connection, [
    'jcnos'              => $jcnos,
    'approximate_amount' => $parked['approximate_amount'],
    'balance_cash'       => $parked['balance_cash'],
    'balance_gpay'       => $parked['balance_gpay'],
    'balance_amount'     => $parked['balance_amount'],
    'discount'           => $parked['discount_amount'],
    'is_bal_in_cash'     => $parked['is_bal_in_cash'],
    'is_bal_in_gpay'     => $parked['is_bal_in_gpay'],
    'is_gst_extra'       => $parked['is_gst_extra'],
    'gst_tax_amount'     => $parked['gst_tax_amount'],
], $user);
if ($sq === 'Failed') fmqp_reply('error', "Payment recorded, but Job Card $jcnos could not be converted. Please close it by hand.", $done);
if ($sq === 'Job Card already Closed') {
    mysqli_query($connection, "UPDATE pending_qr_closures SET status='CONVERTED', updated_at='$now' WHERE jobcard_no=$jcno");
    fmqp_reply('success', "Payment recorded. Job Card $jcnos was already closed.", $done);
}
mysqli_query($connection, "UPDATE pending_qr_closures SET status='CONVERTED', converted_sq_no=$sq, converted_at='$now', updated_at='$now' WHERE jobcard_no=$jcno");
fmqp_reply('success', "Payment recorded. Job Card $jcnos is now Sales Quote $sq.", $done + ['converted_sq' => $sq]);
