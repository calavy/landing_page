ALTER TABLE psb_minat
    ADD COLUMN IF NOT EXISTS umur INT NULL AFTER nama_santri,
    ADD COLUMN IF NOT EXISTS alamat TEXT NULL AFTER umur,
    ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'daftar' AFTER catatan,
    ADD COLUMN IF NOT EXISTS diterima_at TIMESTAMP NULL DEFAULT NULL AFTER status;

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('psb_wa_enabled', '0'),
('psb_wa_notify_pendaftar', '1'),
('psb_fonnte_token', ''),
('psb_wa_recipients', ''),
('psb_wa_template_panitia', ''),
('psb_wa_template_pendaftar', '');
