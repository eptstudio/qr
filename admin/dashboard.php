<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

// İstatistikleri getir
try {
    // Bugünkü siparişler
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_orders, 
               COALESCE(SUM(total_amount), 0) as total_revenue,
               COUNT(CASE WHEN status = 'new' THEN 1 END) as new_orders,
               COUNT(CASE WHEN status = 'preparing' THEN 1 END) as preparing_orders
        FROM orders 
        WHERE DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $todayStats = $stmt->fetch();

    // Toplam istatistikler
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM products WHERE is_available = 1) as total_products,
            (SELECT COUNT(*) FROM tables WHERE is_active = 1) as total_tables,
            (SELECT COUNT(*) FROM categories WHERE is_active = 1) as total_categories,
            (SELECT COUNT(*) FROM orders WHERE status != 'cancelled') as total_all_orders
    ");
    $stmt->execute();
    $globalStats = $stmt->fetch();

    // Son siparişler
    $stmt = $pdo->prepare("
        SELECT o.*, t.table_name, t.table_number
        FROM orders o
        JOIN tables t ON o.table_id = t.id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentOrders = $stmt->fetchAll();

    // Popüler ürünler (bu hafta)
    $stmt = $pdo->prepare("
        SELECT p.name, p.price, SUM(oi.quantity) as total_sold, SUM(oi.total_price) as total_revenue
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)
        AND o.status != 'cancelled'
        GROUP BY p.id, p.name, p.price
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $stmt->execute();
    $popularProducts = $stmt->fetchAll();

} catch (PDOException $e) {
    $todayStats = ['total_orders' => 0, 'total_revenue' => 0, 'new_orders' => 0, 'preparing_orders' => 0];
    $globalStats = ['total_products' => 0, 'total_tables' => 0, 'total_categories' => 0, 'total_all_orders' => 0];
    $recentOrders = [];
    $popularProducts = [];
}

$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo escape($restaurantName); ?></title>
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
                            <a class="nav-link text-white active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="orders.php">
                                <i class="fas fa-shopping-cart me-2"></i>
                                Siparişler
                                <span class="badge bg-danger ms-2" id="newOrdersCount">
                                    <?php echo $todayStats['new_orders']; ?>
                                </span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="products.php">
                                <i class="fas fa-utensils me-2"></i>
                                Ürünler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="tables.php">
                                <i class="fas fa-table me-2"></i>
                                Masalar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="categories.php">
                                <i class="fas fa-tags me-2"></i>
                                Kategoriler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white-50" href="settings.php">
                                <i class="fas fa-cogs me-2"></i>
                                Ayarlar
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
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshStats()">
                                <i class="fas fa-sync-alt me-1"></i>
                                Yenile
                            </button>
                        </div>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-primary" onclick="window.open('../', '_blank')">
                                <i class="fas fa-external-link-alt me-1"></i>
                                Siteyi Görüntüle
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Günlük İstatistikler -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Bugünkü Siparişler
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo $todayStats['total_orders']; ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Bugünkü Gelir
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo formatPrice($todayStats['total_revenue']); ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-lira-sign fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Hazırlanan Siparişler
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo $todayStats['preparing_orders']; ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Aktif Masalar
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php echo $globalStats['total_tables']; ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-table fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Genel İstatistikler -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Genel İstatistikler</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center">
                                        <i class="fas fa-utensils fa-3x text-primary mb-2"></i>
                                        <h4><?php echo $globalStats['total_products']; ?></h4>
                                        <p class="text-muted">Toplam Ürün</p>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <i class="fas fa-tags fa-3x text-success mb-2"></i>
                                        <h4><?php echo $globalStats['total_categories']; ?></h4>
                                        <p class="text-muted">Kategori</p>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <i class="fas fa-table fa-3x text-warning mb-2"></i>
                                        <h4><?php echo $globalStats['total_tables']; ?></h4>
                                        <p class="text-muted">Masa</p>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <i class="fas fa-chart-line fa-3x text-info mb-2"></i>
                                        <h4><?php echo $globalStats['total_all_orders']; ?></h4>
                                        <p class="text-muted">Toplam Sipariş</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- İçerik Alanı -->
                <div class="row">
                    <!-- Son Siparişler -->
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary">Son Siparişler</h6>
                                <a href="orders.php" class="btn btn-sm btn-primary">Tümünü Gör</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recentOrders)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Henüz sipariş yok</p>
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Sipariş #</th>
                                                <th>Masa</th>
                                                <th>Müşteri</th>
                                                <th>Tutar</th>
                                                <th>Durum</th>
                                                <th>Tarih</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo escape($order['table_name']); ?></td>
                                                <td><?php echo escape($order['customer_name'] ?: 'Misafir'); ?></td>
                                                <td><?php echo formatPrice($order['total_amount']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadgeClass($order['status']); ?>">
                                                        <?php echo getOrderStatus($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo formatDate($order['created_at']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Popüler Ürünler -->
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Popüler Ürünler (Bu Hafta)</h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($popularProducts)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-star fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Henüz veri yok</p>
                                </div>
                                <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($popularProducts as $index => $product): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold"><?php echo escape($product['name']); ?></div>
                                            <small class="text-muted"><?php echo formatPrice($product['price']); ?></small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-primary rounded-pill"><?php echo $product['total_sold']; ?></span>
                                            <div class="small text-muted"><?php echo formatPrice($product['total_revenue']); ?></div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hızlı Erişim -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Hızlı Erişim</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <a href="products.php?action=add" class="btn btn-success w-100">
                                            <i class="fas fa-plus me-2"></i>
                                            Yeni Ürün Ekle
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="tables.php?action=add" class="btn btn-info w-100">
                                            <i class="fas fa-plus me-2"></i>
                                            Yeni Masa Ekle
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="orders.php" class="btn btn-warning w-100">
                                            <i class="fas fa-eye me-2"></i>
                                            Siparişleri Görüntüle
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="settings.php" class="btn btn-secondary w-100">
                                            <i class="fas fa-cogs me-2"></i>
                                            Sistem Ayarları
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto refresh için
        function refreshStats() {
            location.reload();
        }

        // Her 30 saniyede bir yeni sipariş sayısını kontrol et
        setInterval(function() {
            fetch('../api/get_new_orders_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('newOrdersCount').textContent = data.count;
                        
                        // Eğer yeni sipariş varsa ses çal
                        if (data.count > 0 && data.hasNew) {
                            playNotificationSound();
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        }, 30000);

        function playNotificationSound() {
            // Basit bir beep sesi için
            const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQAsTXbHm7ahWEwlHn+DyvmMeByOO1vPKdyEGKHfO8N2QQA==');
            audio.play().catch(e => console.log('Ses çalınamadı:', e));
        }

        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            // Son güncelleme zamanını göster
            const now = new Date();
            console.log('Dashboard yüklendi:', now.toLocaleString('tr-TR'));
        });
    </script>
</body>
</html>