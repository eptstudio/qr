<?php
// Restaurant QR Menu System - Hosting Configuration
// qr.suleymankemalak.com için hazır ayarlar

// Veritabanı bağlantı ayarları
define('DB_HOST', 'localhost');
define('DB_NAME', 'u989574955_satnexisacu');
define('DB_USER', 'u989574955_satnexis');
define('DB_PASS', '3jjenejfnljfhdfmdu84793hfdjAkej');

// Site ayarları
define('SITE_URL', 'https://qr.suleymankemalak.com');
define('ADMIN_URL', SITE_URL . '/admin');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// Güvenlik ayarları
define('SESSION_TIMEOUT', 3600); // 1 saat
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Veritabanı bağlantısı
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}

// Oturum başlatma
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zaman dilimi
date_default_timezone_set('Europe/Istanbul');

// Hata raporlama (production için kapalı)
error_reporting(0);
ini_set('display_errors', 0);
?>