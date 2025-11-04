<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Eğer masa parametresi varsa masa sayfasına yönlendir
if (isset($_GET['table'])) {
    header('Location: tables/table.php?table=' . urlencode($_GET['table']));
    exit();
}

// Restoran bilgilerini al
$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
$restaurantPhone = getSetting('restaurant_phone', '');
$restaurantAddress = getSetting('restaurant_address', '');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($restaurantName); ?> - QR Menü Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row min-vh-100">
            <div class="col-12">
                <!-- Header -->
                <header class="bg-primary text-white text-center py-4 mb-4">
                    <div class="container">
                        <h1 class="display-4 fw-bold">
                            <i class="fas fa-utensils me-3"></i>
                            <?php echo escape($restaurantName); ?>
                        </h1>
                        <p class="lead mb-0">QR Menü Sistemi</p>
                    </div>
                </header>

                <!-- Ana İçerik -->
                <main class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <!-- Hoş Geldiniz Kartı -->
                            <div class="card shadow-lg border-0 mb-5">
                                <div class="card-body text-center p-5">
                                    <div class="mb-4">
                                        <i class="fas fa-qrcode fa-5x text-primary mb-3"></i>
                                    </div>
                                    <h2 class="card-title h3 mb-3">Hoş Geldiniz!</h2>
                                    <p class="card-text lead text-muted mb-4">
                                        QR kodu okutarak masanıza özel menüye ulaşabilir ve sipariş verebilirsiniz.
                                    </p>
                                    
                                    <!-- QR Kod Okutma Talimatları -->
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-4">
                                            <div class="step-item">
                                                <div class="step-number bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <span class="fw-bold">1</span>
                                                </div>
                                                <h5 class="fw-bold">QR Kodu Okutun</h5>
                                                <p class="text-muted small">Masanızdaki QR kodu telefonunuzla okutun</p>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="step-item">
                                                <div class="step-number bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <span class="fw-bold">2</span>
                                                </div>
                                                <h5 class="fw-bold">Menüyü İnceleyin</h5>
                                                <p class="text-muted small">Lezzetli yemeklerimizi keşfedin</p>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="step-item">
                                                <div class="step-number bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                                    <span class="fw-bold">3</span>
                                                </div>
                                                <h5 class="fw-bold">Sipariş Verin</h5>
                                                <p class="text-muted small">Sepetinize ekleyip siparişinizi gönderin</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Manuel Masa Seçimi -->
                                    <div class="border-top pt-4">
                                        <h5 class="mb-3">Veya Masa Numaranızı Seçin</h5>
                                        <div class="row" id="tablesList">
                                            <!-- Masalar dinamik olarak yüklenecek -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Restoran Bilgileri -->
                            <?php if ($restaurantPhone || $restaurantAddress): ?>
                            <div class="card shadow border-0">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="fas fa-info-circle me-2"></i>
                                        İletişim Bilgileri
                                    </h5>
                                    <div class="row">
                                        <?php if ($restaurantPhone): ?>
                                        <div class="col-md-6 mb-2">
                                            <i class="fas fa-phone text-primary me-2"></i>
                                            <a href="tel:<?php echo escape($restaurantPhone); ?>" class="text-decoration-none">
                                                <?php echo escape($restaurantPhone); ?>
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($restaurantAddress): ?>
                                        <div class="col-md-6 mb-2">
                                            <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                            <?php echo escape($restaurantAddress); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </main>

                <!-- Footer -->
                <footer class="mt-5 py-4 bg-dark text-white text-center">
                    <div class="container">
                        <p class="mb-0">
                            &copy; <?php echo date('Y'); ?> <?php echo escape($restaurantName); ?>. 
                            Tüm hakları saklıdır.
                        </p>
                        <small class="text-muted">
                            <a href="admin/" class="text-muted text-decoration-none">Admin Girişi</a>
                        </small>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Masaları yükle
        document.addEventListener('DOMContentLoaded', function() {
            loadTables();
        });

        function loadTables() {
            fetch('api/get_tables.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const tablesList = document.getElementById('tablesList');
                        tablesList.innerHTML = '';
                        
                        data.tables.forEach(table => {
                            const col = document.createElement('div');
                            col.className = 'col-6 col-md-3 mb-3';
                            col.innerHTML = `
                                <a href="tables/table.php?table=${table.table_number}" 
                                   class="btn btn-outline-primary w-100 py-3">
                                    <i class="fas fa-table d-block mb-2"></i>
                                    ${table.table_name}
                                </a>
                            `;
                            tablesList.appendChild(col);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading tables:', error);
                });
        }
    </script>
</body>
</html>