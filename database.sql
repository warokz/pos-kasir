CREATE DATABASE IF NOT EXISTS pos_warkop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_warkop;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NULL,
    customer_name VARCHAR(100) NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    paid DECIMAL(12,2) NOT NULL DEFAULT 0,
    change_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_method ENUM('Tunai','QRIS','Transfer') NOT NULL DEFAULT 'Tunai',
    note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    qty INT NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, password, role, status) VALUES
('Pemilik Warkop', 'admin@warkop.test', '$2y$12$80nTnP7tg9xBQpt91Nj4p.aiC0yYHBnkr9ioEOhNr9d2CDED17/Um', 'admin', 'aktif'),
('Kasir Warkop', 'kasir@warkop.test', '$2y$12$3Kmn4vFZ6TfFIaRPNQeTJuxSVKxVdVsuVPY7fKLi2e.ab8eztByWK', 'kasir', 'aktif');

INSERT INTO categories (name) VALUES
('Kopi'), ('Minuman Dingin'), ('Makanan'), ('Snack');

INSERT INTO products (category_id, name, price, stock, status) VALUES
(1, 'Kopi Hitam', 5000, 100, 'aktif'),
(1, 'Kopi Susu', 7000, 100, 'aktif'),
(2, 'Es Teh Manis', 4000, 100, 'aktif'),
(2, 'Es Nutrisari', 5000, 100, 'aktif'),
(3, 'Indomie Goreng', 9000, 50, 'aktif'),
(3, 'Indomie Telur', 12000, 50, 'aktif'),
(4, 'Pisang Goreng', 8000, 40, 'aktif'),
(4, 'Roti Bakar', 10000, 40, 'aktif');

INSERT INTO settings (setting_key, setting_value) VALUES
('store_name', 'WARKOP KITA'),
('store_address', 'Jl. Contoh Alamat Warkop'),
('store_phone', '08xxxxxxxxxx'),
('receipt_footer', 'Terima kasih sudah berbelanja.'),
('printer_mode', 'browser'),
('printer_paper_width', '58'),
('printer_ip', '192.168.1.100'),
('printer_port', '9100'),
('print_auto_after_checkout', '1');
