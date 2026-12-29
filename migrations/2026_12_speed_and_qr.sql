-- Citizen Printz: December 2026 corrections.
-- Adds indexes for faster lists and reports, and the table behind the manual QR on/off setting.
-- No existing data is changed. Works on MySQL and MariaDB, and is safe to run more than once: an index that
-- is already there, or whose table is missing, is skipped. Take a backup, then run it outside working hours:
--   mysql -u USER -p DATABASE < migrations/2026_12_speed_and_qr.sql

SET SESSION sql_mode = ''; -- old zero dates in a table must not stop the change

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'jobcard_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'jobcard_master' AND index_name = 'idx_jc_date') = 0,
  'ALTER TABLE jobcard_master ADD INDEX idx_jc_date (jobcard_date)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'jobcard_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'jobcard_master' AND index_name = 'idx_jc_created_by') = 0,
  'ALTER TABLE jobcard_master ADD INDEX idx_jc_created_by (created_by)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'jobcard_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'jobcard_master' AND index_name = 'idx_jc_customer') = 0,
  'ALTER TABLE jobcard_master ADD INDEX idx_jc_customer (customer_code)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sales_quotation_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sales_quotation_master' AND index_name = 'idx_sq_date') = 0,
  'ALTER TABLE sales_quotation_master ADD INDEX idx_sq_date (quotation_dt_tm)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sales_invoice_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sales_invoice_master' AND index_name = 'idx_si_date') = 0,
  'ALTER TABLE sales_invoice_master ADD INDEX idx_si_date (invoice_dt_tm)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'journal_details') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'journal_details' AND index_name = 'idx_jr_date') = 0,
  'ALTER TABLE journal_details ADD INDEX idx_jr_date (dt)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'journal_details') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'journal_details' AND index_name = 'idx_jr_achead_date') = 0,
  'ALTER TABLE journal_details ADD INDEX idx_jr_achead_date (achead, dt)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'journal_details') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'journal_details' AND index_name = 'idx_jr_link') = 0,
  'ALTER TABLE journal_details ADD INDEX idx_jr_link (link_key)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'canara_transactions') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'canara_transactions' AND index_name = 'idx_ct_jobcard') = 0,
  'ALTER TABLE canara_transactions ADD INDEX idx_ct_jobcard (jobcard_no)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'canara_transactions') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'canara_transactions' AND index_name = 'idx_ct_status') = 0,
  'ALTER TABLE canara_transactions ADD INDEX idx_ct_status (status, created_at)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'jc_design_uploads') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'jc_design_uploads' AND index_name = 'idx_du_jobcard') = 0,
  'ALTER TABLE jc_design_uploads ADD INDEX idx_du_jobcard (jobcard_no)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'receipt_voucher') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'receipt_voucher' AND index_name = 'idx_rv_date') = 0,
  'ALTER TABLE receipt_voucher ADD INDEX idx_rv_date (voucher_date)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'purchase_details') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'purchase_details' AND index_name = 'idx_pd_material') = 0,
  'ALTER TABLE purchase_details ADD INDEX idx_pd_material (material_code)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

SET @cp = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'wastage_master') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'wastage_master' AND index_name = 'idx_wm_material') = 0,
  'ALTER TABLE wastage_master ADD INDEX idx_wm_material (material_code)', 'DO 0');
PREPARE cp_step FROM @cp; EXECUTE cp_step; DEALLOCATE PREPARE cp_step;

CREATE TABLE IF NOT EXISTS manual_qr_settings (
  id TINYINT PRIMARY KEY,
  enabled TINYINT NOT NULL
);
INSERT IGNORE INTO manual_qr_settings (id, enabled) VALUES (1, 1);

-- What is in place now: 14 indexes are expected
SELECT table_name AS table_name, COUNT(DISTINCT index_name) AS indexes_ready FROM information_schema.statistics
  WHERE table_schema = DATABASE() AND index_name IN ('idx_jc_date', 'idx_jc_created_by', 'idx_jc_customer', 'idx_sq_date', 'idx_si_date', 'idx_jr_date', 'idx_jr_achead_date', 'idx_jr_link', 'idx_ct_jobcard', 'idx_ct_status', 'idx_du_jobcard', 'idx_rv_date', 'idx_pd_material', 'idx_wm_material')
  GROUP BY table_name;
