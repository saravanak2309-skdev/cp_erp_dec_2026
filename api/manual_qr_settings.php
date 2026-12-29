<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function qrSettingsError($code, $message) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

if (empty($_SESSION['logged_in'])) qrSettingsError(401, 'Please sign in again.');
$method = $_SERVER['REQUEST_METHOD'];
$admin = in_array($_SESSION['user_type'] ?? '', ['ADMIN', 'SUPERADMIN'], true);
if ($method === 'GET' && ($_GET['view'] ?? '') === 'form') {
    if (!$admin || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
        qrSettingsError(403, 'Administrator access is required.');
    }
    if (empty($_SESSION['manual_qr_token'])) {
        try {
            $_SESSION['manual_qr_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $error) {
            error_log('Manual QR Settings token generation failed: ' . $error->getMessage());
            qrSettingsError(500, 'Could not initialize the settings session.');
        }
    }
    $token = $_SESSION['manual_qr_token'];
    session_write_close();
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<section class="card shadow-sm border-0 m-3" style="max-width:620px">
    <form id="manualQrSettings" class="card-body p-4">
        <h4>Manual QR Settings</h4>
        <p class="text-secondary">When the bank cannot generate a QR code, staff can use the shop's fixed QR on Job Card, Job Card Closing and Advance Payment. It is marked <b>MANUAL QR</b>; staff check the bank app and click <b>Mark as Paid</b>.</p>
        <input type="hidden" name="token" value="<?= $token ?>">
        <fieldset disabled>
            <legend class="fs-6 fw-bold">Bank QR for all users</legend>
            <label class="me-4"><input class="form-check-input" type="radio" name="bank_enabled" value="1" required> On</label>
            <label><input class="form-check-input" type="radio" name="bank_enabled" value="0" required> Off</label>
            <p class="text-secondary small mt-1">Off: new payments go straight to the manual QR. Bank QR codes already given to customers are still checked.</p>
            <div class="fs-6 fw-bold mb-2">Manual QR (the shop's fixed QR) for all users</div>
            <label class="me-4"><input class="form-check-input" type="radio" name="enabled" value="1" required> Enable</label>
            <label><input class="form-check-input" type="radio" name="enabled" value="0" required> Disable</label>
            <div class="mt-4"><button class="btn btn-primary" type="submit">Save settings</button></div>
        </fieldset>
        <p class="mt-3 mb-0" role="status">Loading current setting…</p>
    </form>
</section>
<script>
(function () {
    const form = $('#manualQrSettings');
    const status = form.find('[role=status]');
    const fields = form.find('fieldset');
    function loadOrSave(save) {
        const data = save ? form.serialize() : undefined;
        fields.prop('disabled', true);
        if (save) status.text('Saving…');
        $.ajax({
            url: 'api/manual_qr_settings.php', type: save ? 'POST' : 'GET',
            data: data, dataType: 'json', cache: false, timeout: 10000
        }).done(function (result) {
            form.find('[name=enabled][value="' + Number(result.enabled) + '"]').prop('checked', true);
            form.find('[name=bank_enabled][value="' + Number(result.bank_enabled) + '"]').prop('checked', true);
            const none = !result.enabled && !result.bank_enabled;
            status.toggleClass('text-danger', none).text((save ? 'Saved. ' : '') +
                'Bank QR is ' + (result.bank_enabled ? 'on' : 'off') + '. Manual QR is ' + (result.enabled ? 'enabled.' : 'disabled.') +
                (none ? ' Staff cannot take QR payments.' : ''));
            fields.prop('disabled', false);
        }).fail(function (xhr) {
            status.addClass('text-danger').text((xhr.responseJSON && xhr.responseJSON.error) || 'Could not confirm the setting. HTTP ' + xhr.status + '. Reopen this page to check.');
            if (save) fields.prop('disabled', false);
        });
    }
    form.on('submit', function (event) { event.preventDefault(); loadOrSave(true); });
    form.on('change', 'input', function () { status.text('Unsaved changes.'); });
    loadOrSave(false);
})();
</script>

<?php
    exit;
}

if ($method === 'POST') {
    if (!$admin
        || empty($_SESSION['manual_qr_token']) || !is_string($_POST['token'] ?? null)
        || !hash_equals($_SESSION['manual_qr_token'], $_POST['token'])) {
        qrSettingsError(403, 'Please reopen Manual QR Settings as an administrator.');
    }
    if (!in_array($_POST['enabled'] ?? null, ['0', '1'], true)) {
        qrSettingsError(400, 'Select Enable or Disable.');
    }
    if (!in_array($_POST['bank_enabled'] ?? '1', ['0', '1'], true)) {
        qrSettingsError(400, 'Select On or Off for the bank QR.');
    }
} elseif ($method !== 'GET') {
    qrSettingsError(405, 'Unsupported request.');
}
session_write_close();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/../connect_db.php';
require_once __DIR__ . '/doc_links.php';

if ($method === 'POST') {
    $enabled = (int) $_POST['enabled'];
    // Row 1: manual QR. Row 2: bank QR, left alone if a page opened before this option did not send it.
    $values = "(1,$enabled)" . (isset($_POST['bank_enabled']) ? ',(2,' . (int) $_POST['bank_enabled'] . ')' : '');
    if (!mysqli_query($connection, "CREATE TABLE IF NOT EXISTS manual_qr_settings (
        id TINYINT PRIMARY KEY, enabled TINYINT NOT NULL
    )") || !mysqli_query($connection, "INSERT INTO manual_qr_settings (id,enabled)
        VALUES $values ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)")) {
        qrSettingsError(500, 'Could not save the manual QR setting.');
    }
} else {
    // Preserve existing installations until the first explicit save.
    $rows = mysqli_query($connection, 'SELECT enabled FROM manual_qr_settings WHERE id=1');
    if (!$rows && mysqli_errno($connection) !== 1146) {
        qrSettingsError(500, 'Could not read the manual QR setting.');
    }
    $row = $rows ? mysqli_fetch_assoc($rows) : null;
    $enabled = (int) ($row['enabled'] ?? 1);
}
echo json_encode(['enabled' => $enabled === 1, 'bank_enabled' => cp_bank_qr_enabled($connection)]);
