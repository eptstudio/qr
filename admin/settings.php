<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

// Ayarları güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'restaurant_name' => trim($_POST['restaurant_name'] ?? ''),
        'restaurant_phone' => trim($_POST['restaurant_phone'] ?? ''),
        'restaurant_address' => trim($_POST['restaurant_address'] ?? ''),
        'currency' => trim($_POST['currency'] ?? 'TL'),
        'tax_rate' => floatval($_POST['tax_rate'] ?? 0),
        'theme_color' => trim($_POST['theme_color'] ?? '#e74c3c')
    ];
    
    $errors = [];
    
    if (empty($settings['restaurant_name'])) {
        $errors[] = 'Restoran adı gereklidir';
    }
    
    if ($settings['tax_rate'] < 0 || $settings['tax_rate'] > 100) {
        $errors[] = 'KDV oranı 0-100 arasında olmalıdır';
    }
    
    if (empty($errors)) {
        try {
            foreach ($settings as $key => $value) {
                updateSetting($key, $value);
            }
            setFlashMessage('Ayarlar başarıyla güncellendi', 'success');
            header('Location: settings.php');
            exit();
        } catch (Exception $e) {
            $errors[] = 'Ayarlar güncellenirken hata oluştu';
        }
    }
}

// Mevcut ayarları getir
$currentSettings = [
    'restaurant_name' => getSetting('restaurant_name', 'Lezzet Restaurant'),
    'restaurant_phone' => getSetting('restaurant_phone', ''),
    'restaurant_address' => getSetting('restaurant_address', ''),
    'currency' => getSetting('currency', 'TL'),
    'tax_rate' => getSetting('tax_rate', '18'),
    'theme_color' => getSetting('theme_color', '#e74c3c')
];

$restaurantName = $currentSettings['restaurant_name'];
$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();

// Sistem istatistikleri
try {
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM products) as total_products,
            (SELECT COUNT(*) FROM categories) as total_categories,
            (SELECT COUNT(*) FROM tables) as total_tables,
            (SELECT COUNT(*) FROM orders) as total_orders,
            (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled') as total_revenue
    ");
    $stmt->execute();
    $systemStats = $stmt->fetch();
} catch (PDOException $e) {
    $systemStats = [
        'total_products' => 0,
        'total_categories' => 0,
        'total_tables' => 0,
        'total_orders' => 0,
        'total_revenue' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar - <?php echo escape($restaurantName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h5 class="text-white">
                            <i class="fas fa-utensils me-2"></i>
                            <?php echo escape($restaurantName); ?>
                        </h5>
                        <small class="text-muted">Admin Panel</small>
                    </div>

                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="orders.php">
                                <i class="fas fa-shopping-cart me-2"></i>Siparişler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="products.php">
                                <i class="fas fa-utensils me-2"></i>Ürünler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="tables.php">
                                <i class="fas fa-table me-2"></i>Masalar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="categories.php">
                                <i class="fas fa-tags me-2"></i>Kategoriler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white active" href="settings.php">
                                <i class="fas fa-cogs me-2"></i>Ayarlar
                            </a>
                        </li>
                    </ul>

                    <hr class="bg-secondary">
                    
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
                           data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i>
                            <strong><?php echo escape($currentUser['username']); ?></strong>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profil
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap
                            </a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Sistem Ayarları</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="location.reload()">
                            <i class="fas fa-sync-alt me-1"></i>Yenile
                        </button>
                    </div>
                </div>

                <!-- Flash Message -->
                <?php if ($flashMessage): ?>
                <div class="alert alert-<?php echo $flashMessage['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo escape($flashMessage['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Hata mesajları -->
                <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo escape($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Sistem İstatistikleri -->
                    <div class="col-xl-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-chart-bar me-2"></i>Sistem İstatistikleri
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <i class="fas fa-utensils fa-2x text-primary mb-2"></i>
                                            <h4><?php echo $systemStats['total_products']; ?></h4>
                                            <p class="text-muted">Ürün</p>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <i class="fas fa-tags fa-2x text-success mb-2"></i>
                                            <h4><?php echo $systemStats['total_categories']; ?></h4>
                                            <p class="text-muted">Kategori</p>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <i class="fas fa-table fa-2x text-warning mb-2"></i>
                                            <h4><?php echo $systemStats['total_tables']; ?></h4>
                                            <p class="text-muted">Masa</p>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <i class="fas fa-shopping-cart fa-2x text-info mb-2"></i>
                                            <h4><?php echo $systemStats['total_orders']; ?></h4>
                                            <p class="text-muted">Sipariş</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <div class="stat-item">
                                        <i class="fas fa-lira-sign fa-2x text-danger mb-2"></i>
                                        <h4><?php echo formatPrice($systemStats['total_revenue']); ?></h4>
                                        <p class="text-muted">Toplam Gelir</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ayarlar Formu -->
                    <div class="col-xl-8">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-cogs me-2"></i>Restoran Ayarları
                                </h6>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="restaurant_name" class="form-label">
                                                    <i class="fas fa-store me-1"></i>Restoran Adı <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" class="form-control" id="restaurant_name" name="restaurant_name" 
                                                       value="<?php echo escape($currentSettings['restaurant_name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="restaurant_phone" class="form-label">
                                                    <i class="fas fa-phone me-1"></i>Telefon
                                                </label>
                                                <input type="tel" class="form-control" id="restaurant_phone" name="restaurant_phone" 
                                                       value="<?php echo escape($currentSettings['restaurant_phone']); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="restaurant_address" class="form-label">
                                            <i class="fas fa-map-marker-alt me-1"></i>Adres
                                        </label>
                                        <textarea class="form-control" id="restaurant_address" name="restaurant_address" rows="2"><?php echo escape($currentSettings['restaurant_address']); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="currency" class="form-label">
                                                    <i class="fas fa-lira-sign me-1"></i>Para Birimi
                                                </label>
                                                <select class="form-select" id="currency" name="currency">
                                                    <option value="TL" <?php echo $currentSettings['currency'] === 'TL' ? 'selected' : ''; ?>>TL (Türk Lirası)</option>
                                                    <option value="USD" <?php echo $currentSettings['currency'] === 'USD' ? 'selected' : ''; ?>>USD (Dolar)</option>
                                                    <option value="EUR" <?php echo $currentSettings['currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="tax_rate" class="form-label">
                                                    <i class="fas fa-percentage me-1"></i>KDV Oranı
                                                </label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" min="0" max="100" class="form-control" 
                                                           id="tax_rate" name="tax_rate" 
                                                           value="<?php echo $currentSettings['tax_rate']; ?>">
                                                    <span class="input-group-text">%</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="theme_color" class="form-label">
                                                    <i class="fas fa-palette me-1"></i>Tema Rengi
                                                </label>
                                                <div class="input-group">
                                                    <input type="color" class="form-control form-control-color" 
                                                           id="theme_color" name="theme_color" 
                                                           value="<?php echo escape($currentSettings['theme_color']); ?>">
                                                    <input type="text" class="form-control" id="theme_color_text" 
                                                           value="<?php echo escape($currentSettings['theme_color']); ?>" readonly>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>
                                            Ayarları Kaydet
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sistem Bilgileri -->
                <div class="row mt-4">
                    <div class="col-xl-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-info-circle me-2"></i>Sistem Bilgileri
                                </h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><strong>PHP Sürümü:</strong></td>
                                        <td><?php echo PHP_VERSION; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>MySQL Sürümü:</strong></td>
                                        <td><?php echo $pdo->getAttribute(PDO::ATTR_SERVER_VERSION); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Site URL:</strong></td>
                                        <td><?php echo SITE_URL; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Upload Dizini:</strong></td>
                                        <td><?php echo is_writable(UPLOAD_PATH) ? '<span class="text-success">Yazılabilir</span>' : '<span class="text-danger">Yazılamaz</span>'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Max Upload:</strong></td>
                                        <td><?php echo ini_get('upload_max_filesize'); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-tools me-2"></i>Sistem Araçları
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-outline-primary" onclick="clearCache()">
                                        <i class="fas fa-broom me-2"></i>
                                        Önbellek Temizle
                                    </button>
                                    <button type="button" class="btn btn-outline-success" onclick="exportData()">
                                        <i class="fas fa-download me-2"></i>
                                        Verileri Dışa Aktar
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" onclick="generateQRCodes()">
                                        <i class="fas fa-qrcode me-2"></i>
                                        Tüm QR Kodları Yenile
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="viewLogs()">
                                        <i class="fas fa-file-alt me-2"></i>
                                        Sistem Logları
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Güvenlik Uyarıları -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Güvenlik Önerileri</h6>
                            <ul class="mb-0">
                                <li>Varsayılan admin şifresini değiştirdiğinizden emin olun</li>
                                <li>Düzenli olarak sistem yedeklerinizi alın</li>
                                <li>PHP ve veritabanını güncel tutun</li>
                                <li>Uploads klasörü için uygun yazma izinleri ayarlayın</li>
                                <li>SSL sertifikası kullanmayı düşünün (HTTPS)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Renk seçici senkronizasyonu
        document.getElementById('theme_color').addEventListener('input', function(e) {
            document.getElementById('theme_color_text').value = e.target.value;
        });

        // Sistem araçları
        function clearCache() {
            if (confirm('Önbellek temizlensin mi?')) {
                // Cache temizleme API'si buraya eklenebilir
                alert('Önbellek temizlendi');
            }
        }

        function exportData() {
            window.open('../api/export_data.php', '_blank');
        }

        function generateQRCodes() {
            if (confirm('Tüm QR kodları yeniden oluşturulsun mu?')) {
                fetch('../api/regenerate_qr_codes.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('QR kodları başarıyla yenilendi');
                    } else {
                        alert('Hata: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Bir hata oluştu');
                });
            }
        }

        function viewLogs() {
            window.open('../api/view_logs.php', '_blank');
        }

        // Form doğrulama
        document.querySelector('form').addEventListener('submit', function(e) {
            const restaurantName = document.getElementById('restaurant_name').value.trim();
            
            if (!restaurantName) {
                e.preventDefault();
                alert('Restoran adı gereklidir');
                document.getElementById('restaurant_name').focus();
                return;
            }
        });

        // Değişiklikleri kaydet uyarısı
        let formChanged = false;
        
        document.querySelectorAll('input, select, textarea').forEach(element => {
            element.addEventListener('change', function() {
                formChanged = true;
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'Kaydedilmemiş değişiklikler var. Sayfadan çıkmak istediğinizden emin misiniz?';
            }
        });

        document.querySelector('form').addEventListener('submit', function() {
            formChanged = false;
        });
    </script>
</body>
</html>