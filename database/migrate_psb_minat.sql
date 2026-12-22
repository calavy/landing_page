CREATE TABLE IF NOT EXISTS psb_minat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_wali VARCHAR(150) NOT NULL,
    no_wa VARCHAR(40) NOT NULL,
    nama_santri VARCHAR(150) NOT NULL,
    umur INT NULL,
    alamat TEXT NULL,
    jenjang VARCHAR(80) NOT NULL DEFAULT '',
    catatan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('biaya_muadalah', 'Rp 150.000'),
('biaya_wustho', 'Rp 150.000'),
('biaya_ulya', 'Rp 150.000'),
('biaya_catatan', 'Nominal dapat berubah sesuai keputusan pondok. Konfirmasi ke panitia bila perlu.'),
('biaya_rekening', ''),
('psb_biaya_groups', '');
