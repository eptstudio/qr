-- Restaurant QR Menu System Database - Hosting Sürümü
-- Sadece tabloları ve verileri oluşturur (CREATE DATABASE komutu yok)

-- Kullanıcılar tablosu (Admin girişi için)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'manager') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kategoriler tablosu
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ürünler tablosu
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category_id INT,
    image VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Masalar tablosu
CREATE TABLE tables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    table_number VARCHAR(50) UNIQUE NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    qr_code VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Siparişler tablosu
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    table_id INT NOT NULL,
    customer_name VARCHAR(100),
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('new', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'new',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE CASCADE
);

-- Sipariş öğeleri tablosu
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    notes TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Sistem ayarları tablosu
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Varsayılan veri ekleme
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@restaurant.com', 'admin');
-- Şifre: password

INSERT INTO categories (name, description, sort_order) VALUES 
('Başlangıçlar', 'Soğuk ve sıcak başlangıç tarifleri', 1),
('Ana Yemekler', 'Et ve tavuk yemekleri', 2),
('Tatlılar', 'Geleneksel ve modern tatlılar', 3),
('İçecekler', 'Soğuk ve sıcak içecekler', 4);

INSERT INTO products (name, description, price, category_id, is_available, sort_order) VALUES 
('Mercimek Çorbası', 'Geleneksel kırmızı mercimek çorbası', 25.00, 1, 1, 1),
('Çoban Salatası', 'Domates, salatalık, soğan, maydanoz', 30.00, 1, 1, 2),
('Tavuk Şiş', 'Izgara tavuk şiş, pilav, salata', 85.00, 2, 1, 1),
('Köfte', 'Ev yapımı köfte, patates, salata', 75.00, 2, 1, 2),
('Baklava', '3 adet baklava', 45.00, 3, 1, 1),
('Çay', 'Türk çayı', 8.00, 4, 1, 1),
('Ayran', 'Ev yapımı ayran', 15.00, 4, 1, 2);

INSERT INTO tables (table_number, table_name, is_active) VALUES 
('1', 'Masa 1', 1),
('2', 'Masa 2', 1),
('3', 'Masa 3', 1),
('4', 'Masa 4', 1),
('5', 'Masa 5', 1),
('6', 'Masa 6', 1);

INSERT INTO settings (setting_key, setting_value, description) VALUES 
('restaurant_name', 'Lezzet Restaurant', 'Restoran adı'),
('restaurant_phone', '+90 555 123 4567', 'Restoran telefonu'),
('restaurant_address', 'İstanbul, Türkiye', 'Restoran adresi'),
('currency', 'TL', 'Para birimi'),
('tax_rate', '18', 'KDV oranı'),
('theme_color', '#e74c3c', 'Tema rengi');