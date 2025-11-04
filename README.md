# Restaurant QR Menu System

Modern, responsive ve tam özellikli QR menü sistemi. Müşteriler QR kod okutarak masalarına özel menüye ulaşabilir ve sipariş verebilir.

## 🚀 Özellikler

### Müşteri Tarafı
- **QR Kod Desteği**: Her masa için benzersiz QR kod
- **Mobil Uyumlu Menü**: Responsive tasarım
- **Kolay Sipariş**: Sepet sistemi ve anlık sipariş
- **Kategori Filtreleme**: Ürünleri kategorilere göre görüntüleme
- **Ürün Detayları**: Resim, açıklama ve fiyat bilgileri

### Admin Paneli
- **Sipariş Yönetimi**: Gerçek zamanlı sipariş takibi
- **Ürün Yönetimi**: Ürün ekleme, düzenleme, silme
- **Kategori Yönetimi**: Kategori düzenleme ve sıralama
- **Masa Yönetimi**: Masa ekleme ve QR kod oluşturma
- **Raporlama**: Satış istatistikleri ve analizler
- **Ayarlar**: Sistem konfigürasyonu

### Teknik Özellikler
- **Backend**: PHP 7.4+ & MySQL
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **QR Kodlar**: Otomatik QR kod oluşturma
- **Güvenlik**: Session yönetimi, CSRF koruması
- **SEO Uyumlu**: Temiz URL yapısı
- **Performans**: Önbellek sistemi ve optimizasyon

## 📋 Sistem Gereksinimleri

### Minimum Gereksinimler
- **PHP**: 7.4 veya üzeri
- **MySQL**: 5.7 veya üzeri (MariaDB 10.2+)
- **Apache**: 2.4+ (mod_rewrite etkin)
- **RAM**: 512MB
- **Disk**: 100MB

### Önerilen PHP Eklentileri
- `mysqli` veya `pdo_mysql`
- `gd` (resim işleme için)
- `json`
- `mbstring`
- `openssl`
- `curl`
- `fileinfo`

## 🛠️ Kurulum

### 1. Dosyaları İndirin
```bash
git clone https://github.com/your-repo/restaurant-qr-system.git
cd restaurant-qr-system
```

### 2. Dosya Yapısını Oluşturun
```
restaurant-qr-system/
├── admin/                  # Admin panel dosyaları
│   ├── index.php          # Admin giriş
│   ├── dashboard.php      # Ana panel
│   ├── orders.php         # Sipariş yönetimi
│   ├── products.php       # Ürün yönetimi
│   ├── tables.php         # Masa yönetimi
│   ├── categories.php     # Kategori yönetimi
│   ├── settings.php       # Sistem ayarları
│   ├── profile.php        # Profil ayarları
│   └── logout.php         # Çıkış
├── api/                   # API dosyaları
│   ├── create_order.php   # Sipariş oluşturma
│   ├── get_tables.php     # Masa listesi
│   ├── get_order_details.php # Sipariş detayları
│   └── ...
├── assets/                # Statik dosyalar
│   ├── css/
│   │   ├── style.css      # Ana CSS
│   │   ├── menu.css       # Menü CSS
│   │   └── admin.css      # Admin CSS
│   └── js/
│       └── main.js        # Ana JavaScript
├── includes/              # PHP include dosyaları
│   ├── config.php         # Veritabanı ayarları
│   ├── functions.php      # Yardımcı fonksiyonlar
│   └── auth.php           # Kimlik doğrulama
├── tables/                # Masa sayfaları
│   └── table.php          # Masa menü sayfası
├── uploads/               # Yüklenen dosyalar
│   ├── qrcodes/          # QR kodları
│   └── products/         # Ürün resimleri
├── vendor/                # Kütüphaneler
│   └── phpqrcode/        # QR kod kütüphanesi
├── index.php             # Ana sayfa
├── .htaccess             # Apache yapılandırması
└── database.sql          # Veritabanı şeması
```

### 3. Veritabanını Oluşturun
```sql
-- MySQL/MariaDB'de yeni veritabanı oluşturun
CREATE DATABASE restaurant_qr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- database.sql dosyasını import edin
mysql -u kullanici_adi -p restaurant_qr < database.sql
```

### 4. Veritabanı Ayarlarını Yapılandırın
`includes/config.php` dosyasını düzenleyin:

```php
// Veritabanı ayarları
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant_qr');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');

// Site ayarları
define('SITE_URL', 'http://yourdomain.com');
```

### 5. Dosya İzinlerini Ayarlayın
```bash
# Uploads klasörüne yazma izni verin
chmod 755 uploads/
chmod 755 uploads/qrcodes/
chmod 755 uploads/products/

# Apache için okuma izni
chown -R www-data:www-data .
```

### 6. Apache Virtual Host (Opsiyonel)
```apache
<VirtualHost *:80>
    ServerName restaurant.local
    DocumentRoot /path/to/restaurant-qr-system
    
    <Directory /path/to/restaurant-qr-system>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/restaurant_error.log
    CustomLog ${APACHE_LOG_DIR}/restaurant_access.log combined
</VirtualHost>
```

## 🔧 İlk Kurulum Adımları

### 1. Admin Hesabına Giriş Yapın
- URL: `http://yourdomain.com/admin`
- Kullanıcı Adı: `admin`
- Şifre: `password`

**⚠️ ÖNEMLİ**: İlk girişten sonra şifrenizi mutlaka değiştirin!

### 2. Sistem Ayarlarını Yapılandırın
1. **Admin > Ayarlar** bölümüne gidin
2. Restoran bilgilerini girin:
   - Restoran adı
   - Telefon numarası
   - Adres
   - Para birimi
   - KDV oranı

### 3. Kategorileri Oluşturun
1. **Admin > Kategoriler** bölümüne gidin
2. Kategori ekleyin (örn: Başlangıçlar, Ana Yemekler, Tatlılar, İçecekler)
3. Sıralamayı ayarlayın

### 4. Ürünleri Ekleyin
1. **Admin > Ürünler** bölümüne gidin
2. Her kategori için ürünler ekleyin:
   - Ürün adı ve açıklaması
   - Fiyat
   - Kategori
   - Ürün resmi

### 5. Masaları Oluşturun
1. **Admin > Masalar** bölümüne gidin
2. Masaları ekleyin (örn: Masa 1, Masa 2, VIP Masa)
3. QR kodları otomatik oluşturulacak
4. QR kodları yazdırıp masalara yerleştirin

## 📱 Kullanım

### Müşteri Kullanımı
1. Müşteri masadaki QR kodu okutir
2. Otomatik olarak o masaya özel menüye yönlendirilir
3. Ürünleri sepete ekler
4. Sipariş notları ekleyebilir
5. Siparişi gönderir

### Admin Kullanımı
1. **Dashboard**: Günlük özet ve istatistikler
2. **Siparişler**: Yeni siparişleri görüntüle ve durumlarını güncelle
3. **Ürünler**: Menü ürünlerini yönet
4. **Masalar**: QR kodları oluştur ve yönet
5. **Raporlar**: Satış analizleri

## 🔒 Güvenlik

### Temel Güvenlik Ayarları
1. **Admin şifresini değiştirin**
2. **HTTPS kullanın** (production ortamında)
3. **Veritabanı şifrelerini güçlü yapın**
4. **Dosya izinlerini kontrol edin**
5. **Düzenli yedek alın**

### .htaccess Güvenlik Özellikleri
- Hassas dosyaları gizleme
- SQL injection koruması
- XSS koruması
- CSRF koruması
- Rate limiting

## 🎨 Özelleştirme

### Tema Rengi Değiştirme
`admin/settings.php` üzerinden tema rengini değiştirebilirsiniz.

### CSS Özelleştirme
```css
/* assets/css/style.css içinde */
:root {
    --primary-color: #your-color;
}
```

### Logo Ekleme
1. Logo dosyasını `assets/images/` klasörüne yükleyin
2. `index.php` ve ilgili template dosyalarını düzenleyin

## 🚀 Production Ortamına Geçiş

### 1. Güvenlik Kontrolleri
```php
// includes/config.php içinde
error_reporting(0);
ini_set('display_errors', 0);
```

### 2. .htaccess Güncellemeleri
```apache
# HTTPS yönlendirmesi etkinleştirin
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 3. SSL Sertifikası
Let's Encrypt veya ticari SSL sertifikası kurun.

### 4. Performans Optimizasyonu
- **Önbellek** etkinleştirin
- **CDN** kullanın
- **Resim optimizasyonu** yapın

## 📊 Yedekleme

### Veritabanı Yedeği
```bash
# Manuel yedek
mysqldump -u username -p restaurant_qr > backup.sql

# Otomatik yedek (crontab)
0 2 * * * mysqldump -u username -p restaurant_qr > /backups/db_$(date +\%Y\%m\%d).sql
```

### Dosya Yedeği
```bash
# Uploads klasörü yedeği
tar -czf uploads_backup.tar.gz uploads/
```

## 🐛 Sorun Giderme

### Yaygın Sorunlar

#### 1. QR Kodları Oluşturulmuyor
- `uploads/qrcodes/` klasörünün yazma izni olduğunu kontrol edin
- PHP GD eklentisinin yüklü olduğunu kontrol edin

#### 2. Resimler Yüklenmiyor
- `uploads/` klasörünün yazma izni olduğunu kontrol edin
- PHP `upload_max_filesize` ayarını kontrol edin

#### 3. Admin Paneline Erişilemiyor
- `includes/config.php` dosyasındaki veritabanı ayarlarını kontrol edin
- Apache mod_rewrite modülünün etkin olduğunu kontrol edin

#### 4. Siparişler Gelmiyor
- Veritabanı bağlantısını kontrol edin
- API dosyalarının erişilebilir olduğunu kontrol edin

### Log Dosyaları
```bash
# Apache error log
tail -f /var/log/apache2/error.log

# PHP error log
tail -f /var/log/php/error.log
```

## 🔄 Güncelleme

### Sürüm Güncelleme Adımları
1. **Yedek alın** (veritabanı + dosyalar)
2. Yeni dosyaları indirin
3. `includes/config.php` ayarlarınızı koruyun
4. Gerekirse veritabanı şemasını güncelleyin
5. Teste edin

### Geliştirme Ortamı
```bash
# Git ile güncelleme
git pull origin main

# Composer (gelecek sürümlerde)
composer update
```

## 📞 Destek ve Katkı

### Destek
- [GitHub Issues](https://github.com/your-repo/issues)
- [Dokümantasyon](https://docs.your-site.com)

### Katkıda Bulunma
1. Fork yapın
2. Feature branch oluşturun
3. Değişiklikleri commit edin
4. Pull request gönderin

## 📄 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Detaylar için LICENSE dosyasına bakın.

## 🙏 Teşekkürler

- Bootstrap CSS Framework
- Font Awesome Icons
- QR Server API
- PHP Community

---

**📧 İletişim**: info@yourcompany.com  
**🌐 Website**: https://yourwebsite.com  
**📱 Demo**: https://demo.yourwebsite.com

> **Not**: Bu sistem açık kaynak kodludur ve GPL v3 lisansı altındadır. Ticari kullanım için lisans gerekebilir.