<?php
// Keep retired machines available to historical joins and reports.
function ensure_machine_lifecycle($connection) {
    $columns = mysqli_query($connection, "SHOW COLUMNS FROM machine_master LIKE 'retired_at'");
    if (!$columns) {
        throw new RuntimeException('Unable to check machine status.');
    }
    if (mysqli_num_rows($columns) === 0) {
        if (!mysqli_query($connection, "ALTER TABLE machine_master ADD COLUMN retired_at DATETIME NULL DEFAULT NULL")) {
            throw new RuntimeException('Unable to initialize machine status.');
        }
    }
}
