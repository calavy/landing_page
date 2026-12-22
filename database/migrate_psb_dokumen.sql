ALTER TABLE psb_minat
    ADD COLUMN IF NOT EXISTS dokumen TEXT NULL AFTER catatan;

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('psb_formulir_fields', ''),
('psb_formulir_docs', '');
