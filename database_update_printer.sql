-- Jalankan file ini jika Anda sudah pernah menginstall POS versi sebelumnya.
-- Untuk instalasi baru, cukup import database.sql.

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO settings (setting_key, setting_value) VALUES
('store_name', 'WARKOP KITA'),
('store_address', 'Jl. Contoh Alamat Warkop'),
('store_phone', '08xxxxxxxxxx'),
('receipt_footer', 'Terima kasih sudah berbelanja.'),
('printer_mode', 'browser'),
('printer_paper_width', '58'),
('printer_ip', '192.168.1.100'),
('printer_port', '9100'),
('print_auto_after_checkout', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
