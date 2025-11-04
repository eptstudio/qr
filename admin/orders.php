<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

// Sipariş durumu güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $orderId = intval($_POST['order_id']);
        $newStatus = $_POST['status'];
        
        $validStatuses = ['new', 'preparing', 'ready', 'completed', 'cancelled'];
        if (in_array($newStatus, $validStatuses)) {
            try {
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $orderId]);
                setFlashMessage('Sipariş durumu güncellendi', 'success');
            } catch (PDOException $e) {
                setFlashMessage('Hata: Sipariş durumu güncellenemedi', 'danger');
            }
        }
        header('Location: orders.php');
        exit();
    }
}

// Filtreleme parametreleri
$status = $_GET['status'] ?? '';
$date = $_GET['date'] ?? '';
$table = $_GET['table'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

// Siparişleri getir
$whereConditions = [];
$params = [];

if ($status && $status !== 'all') {
    $whereConditions[] = "o.status = ?";
    $params[] = $status;
}

if ($date) {
    $whereConditions[] = "DATE(o.created_at) = ?";
    $params[] = $date;
}

if ($table) {
    $whereConditions[] = "t.table_number = ?";
    $params[] = $table;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

try {
    // Toplam sayı
    $countQuery = "
        SELECT COUNT(*) as total 
        FROM orders o 
        JOIN tables t ON o.table_id = t.id 
        $whereClause
    ";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalOrders = $stmt->fetch()['total'];
    
    $totalPages = ceil($totalOrders / $perPage);
    $offset = ($page - 1) * $perPage;
    
    // Siparişler
    $query = "
        SELECT o.*, t.table_name, t.table_number,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
        FROM orders o 
        JOIN tables t ON o.table_id = t.id 
        $whereClause
        ORDER BY o.created_at DESC 
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Masaları getir (filter için)
    $stmt = $pdo->prepare("SELECT DISTINCT table_number, table_name FROM tables WHERE is_active = 1 ORDER BY CAST(table_number AS UNSIGNED)");
    $stmt->execute();
    $tables = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $orders = [];
    $tables = [];
    $totalOrders = 0;
    $totalPages = 1;
}

$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siparişler - <?php echo escape($restaurantName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <style>
        .order-card {
            transition: all 0.3s ease;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .status-new { border-left: 4px solid #007bff; }
        .status-preparing { border-left: 4px solid #ffc107; }
        .status-ready { border-left: 4px solid #17a2b8; }
        .status-completed { border-left: 4px solid #28a745; }
        .status-cancelled { border-left: 4px solid #dc3545; }
    </style>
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
                            <a class="nav-link text-white active" href="orders.php">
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
                            <a class="nav-link text-white-50" href="settings.php">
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
                    <h1 class="h2">Siparişler</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-2" onclick="location.reload()">
                            <i class="fas fa-sync-alt me-1"></i>Yenile
                        </button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="autoRefresh()">
                            <i class="fas fa-play me-1"></i>
                            <span id="autoRefreshText">Otomatik Yenileme</span>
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

                <!-- Filtreler -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="orders.php" class="row g-3">
                            <div class="col-md-3">
                                <label for="status" class="form-label">Durum</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">Tümü</option>
                                    <option value="new" <?php echo $status === 'new' ? 'selected' : ''; ?>>Yeni</option>
                                    <option value="preparing" <?php echo $status === 'preparing' ? 'selected' : ''; ?>>Hazırlanıyor</option>
                                    <option value="ready" <?php echo $status === 'ready' ? 'selected' : ''; ?>>Hazır</option>
                                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Tamamlandı</option>
                                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>İptal</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="date" class="form-label">Tarih</label>
                                <input type="date" class="form-control" id="date" name="date" value="<?php echo escape($date); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="table" class="form-label">Masa</label>
                                <select class="form-select" id="table" name="table">
                                    <option value="">Tüm Masalar</option>
                                    <?php foreach ($tables as $tableOption): ?>
                                    <option value="<?php echo escape($tableOption['table_number']); ?>" 
                                            <?php echo $table === $tableOption['table_number'] ? 'selected' : ''; ?>>
                                        <?php echo escape($tableOption['table_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filtrele
                                </button>
                                <a href="orders.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Temizle
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Siparişler -->
                <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                    <h4>Sipariş Bulunamadı</h4>
                    <p class="text-muted">Seçilen kriterlere uygun sipariş bulunmuyor.</p>
                </div>
                <?php else: ?>
                <div class="row" id="ordersContainer">
                    <?php foreach ($orders as $order): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card order-card status-<?php echo $order['status']; ?>">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="fas fa-receipt me-2"></i>
                                    Sipariş #<?php echo $order['id']; ?>
                                </h6>
                                <span class="badge <?php echo getStatusBadgeClass($order['status']); ?>">
                                    <?php echo getOrderStatus($order['status']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <strong><i class="fas fa-table me-1"></i>Masa:</strong><br>
                                        <?php echo escape($order['table_name']); ?>
                                    </div>
                                    <div class="col-6">
                                        <strong><i class="fas fa-user me-1"></i>Müşteri:</strong><br>
                                        <?php echo escape($order['customer_name'] ?: 'Misafir'); ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <strong><i class="fas fa-clock me-1"></i>Tarih:</strong><br>
                                        <small><?php echo formatDate($order['created_at']); ?></small>
                                    </div>
                                    <div class="col-6">
                                        <strong><i class="fas fa-lira-sign me-1"></i>Tutar:</strong><br>
                                        <span class="h6 text-success"><?php echo formatPrice($order['total_amount']); ?></span>
                                    </div>
                                </div>

                                <?php if ($order['notes']): ?>
                                <div class="mb-3">
                                    <strong><i class="fas fa-sticky-note me-1"></i>Not:</strong><br>
                                    <small class="text-muted"><?php echo escape($order['notes']); ?></small>
                                </div>
                                <?php endif; ?>

                                <div class="row">
                                    <div class="col-12">
                                        <small class="text-muted">
                                            <i class="fas fa-list me-1"></i>
                                            <?php echo $order['item_count']; ?> ürün
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row g-2">
                                    <div class="col">
                                        <button class="btn btn-sm btn-outline-primary w-100" 
                                                onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>Detay
                                        </button>
                                    </div>
                                    <?php if ($order['status'] !== 'completed' && $order['status'] !== 'cancelled'): ?>
                                    <div class="col">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <?php
                                            $nextStatus = '';
                                            $nextStatusText = '';
                                            $btnClass = '';
                                            
                                            switch ($order['status']) {
                                                case 'new':
                                                    $nextStatus = 'preparing';
                                                    $nextStatusText = 'Hazırla';
                                                    $btnClass = 'btn-warning';
                                                    break;
                                                case 'preparing':
                                                    $nextStatus = 'ready';
                                                    $nextStatusText = 'Hazır';
                                                    $btnClass = 'btn-info';
                                                    break;
                                                case 'ready':
                                                    $nextStatus = 'completed';
                                                    $nextStatusText = 'Tamamla';
                                                    $btnClass = 'btn-success';
                                                    break;
                                            }
                                            ?>
                                            <?php if ($nextStatus): ?>
                                            <input type="hidden" name="status" value="<?php echo $nextStatus; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $btnClass; ?> w-100">
                                                <?php echo $nextStatusText; ?>
                                            </button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Sayfalama -->
                <?php if ($totalPages > 1): ?>
                <nav aria-label="Sipariş sayfalaması">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                Önceki
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Sonraki
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Sipariş Detay Modal -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sipariş Detayları</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailContent">
                    <!-- Detaylar buraya yüklenecek -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let autoRefreshInterval = null;
        let isAutoRefreshing = false;

        function autoRefresh() {
            const btn = document.querySelector('button[onclick="autoRefresh()"]');
            const text = document.getElementById('autoRefreshText');
            
            if (isAutoRefreshing) {
                clearInterval(autoRefreshInterval);
                isAutoRefreshing = false;
                btn.innerHTML = '<i class="fas fa-play me-1"></i><span id="autoRefreshText">Otomatik Yenileme</span>';
                btn.className = 'btn btn-sm btn-primary';
            } else {
                autoRefreshInterval = setInterval(() => {
                    location.reload();
                }, 30000);
                isAutoRefreshing = true;
                btn.innerHTML = '<i class="fas fa-stop me-1"></i><span id="autoRefreshText">Durdur</span>';
                btn.className = 'btn btn-sm btn-danger';
            }
        }

        function viewOrderDetails(orderId) {
            fetch(`../api/get_order_details.php?id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('orderDetailContent').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('orderDetailModal')).show();
                    } else {
                        alert('Sipariş detayları yüklenemedi');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Bir hata oluştu');
                });
        }

        // Sayfa yüklendiğinde bugünkü siparişleri göster
        document.addEventListener('DOMContentLoaded', function() {
            if (!window.location.search) {
                const today = new Date().toISOString().split('T')[0];
                window.location.search = `?date=${today}`;
            }
        });
    </script>
</body>
</html>