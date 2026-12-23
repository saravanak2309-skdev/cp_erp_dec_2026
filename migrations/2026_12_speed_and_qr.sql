-- Citizen Printz: December 2026 corrections.
-- Adds indexes for faster lists and reports, and the table behind the manual QR on/off setting.
-- No existing data is changed. Safe to run more than once (MariaDB). Take a backup, then run it outside
-- working hours:   mysql -u USER -p DATABASE < migrations/2026_12_speed_and_qr.sql

ALTER TABLE jobcard_master
  ADD INDEX IF NOT EXISTS idx_jc_date (jobcard_date),
  ADD INDEX IF NOT EXISTS idx_jc_created_by (created_by),
  ADD INDEX IF NOT EXISTS idx_jc_customer (customer_code);
ALTER TABLE sales_quotation_master ADD INDEX IF NOT EXISTS idx_sq_date (quotation_dt_tm);
ALTER TABLE sales_invoice_master ADD INDEX IF NOT EXISTS idx_si_date (invoice_dt_tm);
ALTER TABLE journal_details
  ADD INDEX IF NOT EXISTS idx_jr_date (dt),
  ADD INDEX IF NOT EXISTS idx_jr_achead_date (achead, dt),
  ADD INDEX IF NOT EXISTS idx_jr_link (link_key);
ALTER TABLE canara_transactions
  ADD INDEX IF NOT EXISTS idx_ct_jobcard (jobcard_no),
  ADD INDEX IF NOT EXISTS idx_ct_status (status, created_at);
ALTER TABLE jc_design_uploads ADD INDEX IF NOT EXISTS idx_du_jobcard (jobcard_no);
ALTER TABLE receipt_voucher ADD INDEX IF NOT EXISTS idx_rv_date (voucher_date);
ALTER TABLE purchase_details ADD INDEX IF NOT EXISTS idx_pd_material (material_code);
ALTER TABLE wastage_master ADD INDEX IF NOT EXISTS idx_wm_material (material_code);

CREATE TABLE IF NOT EXISTS manual_qr_settings (
  id TINYINT PRIMARY KEY,
  enabled TINYINT NOT NULL
);
INSERT IGNORE INTO manual_qr_settings (id, enabled) VALUES (1, 1);
