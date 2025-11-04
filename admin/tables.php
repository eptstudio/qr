<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

$action = $_GET['action'] ?? 'list';
$tableId = intval($_GET['id'] ?? 0);

// Masa ekleme/düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tableNumber = trim($_POST['table_number'] ?? '');
    $tableName = trim($_POST['table_name'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    if (empty($tableNumber)) $errors[] = 'Masa numarası gereklidir';
    if (empty($tableName)) $errors[] = 'Masa adı gereklidir';
    
    // Masa numarası benzersizlik kontrolü
    if (!empty($tableNumber)) {
        $stmt = $pdo->prepare("SELECT id FROM tables WHERE table_number = ? AND id != ?");
        $stmt->execute([$tableNumber, $tableId]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu masa numarası zaten kullanılıyor';
        }
    }
    
    if (empty($errors)) {
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO tables (table_number, table_name, is_active) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$tableNumber, $tableName, $isActive]);
                $newTableId = $pdo->lastInsertId();
                
                // QR kod oluştur
                generateTableQRCode($newTableId, $tableNumber);
                
                setFlashMessage('Masa başarıyla eklendi', 'success');
            } else {
                $stmt = $pdo->prepare("
                    UPDATE tables 
                    SET table_number = ?, table_name = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$tableNumber, $tableName, $isActive, $tableId]);
                
                // QR kod güncelle
                generateTableQRCode($tableId, $tableNumber);
                
                setFlashMessage('Masa başarıyla güncellendi', 'success');
            }
            
            header('Location: tables.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'Veritabanı hatası';
        }
    }
}

// Masa silme
if (isset($_GET['delete']) && $_GET['delete'] === '1' && $tableId > 0) {
    try {
        // Önce bu masaya ait siparişler var mı kontrol et
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE table_id = ?");
        $stmt->execute([$tableId]);
        $orderCount = $stmt->fetch()['count'];
        
        if ($orderCount > 0) {
            setFlashMessage('Bu masaya ait siparişler olduğu için silinemez', 'danger');
        } else {
            $stmt = $pdo->prepare("DELETE FROM tables WHERE id = ?");
            $stmt->execute([$tableId]);
            setFlashMessage('Masa başarıyla silindi', 'success');
        }
    } catch (PDOException $e) {
        setFlashMessage('Masa silinemedi', 'danger');
    }
    header('Location: tables.php');
    exit();
}

// QR kod oluşturma fonksiyonu
function generateTableQRCode($tableId, $tableNumber) {
    global $pdo;
    
    $tableUrl = SITE_URL . '/tables/table.php?table=' . urlencode($tableNumber);
    $qrFilename = 'table_' . $tableNumber . '_qr.png';
    
    try {
        $qrPath = generateQRCode($tableUrl, $qrFilename);
        
        // QR kod yolunu veritabanında güncelle
        $stmt = $pdo->prepare("UPDATE tables SET qr_code = ? WHERE id = ?");
        $stmt->execute([$qrPath, $tableId]);
        
        return $qrPath;
    } catch (Exception $e) {
        return false;
    }
}

// Düzenleme için masa bilgilerini getir
if ($action === 'edit' && $tableId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM tables WHERE id = ?");
        $stmt->execute([$tableId]);
        $table = $stmt->fetch();
        if (!$table) {
            header('Location: tables.php');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: tables.php');
        exit();
    }
} elseif ($action === 'list') {
    // Masa listesi
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, 
                   COUNT(o.id) as total_orders,
                   COALESCE(SUM(o.total_amount), 0) as total_revenue
            FROM tables t 
            LEFT JOIN orders o ON t.id = o.table_id 
            GROUP BY t.id 
            ORDER BY CAST(t.table_number AS UNSIGNED), t.table_number
        ");
        $stmt->execute();
        $tables = $stmt->fetchAll();
    } catch (PDOException $e) {
        $tables = [];
    }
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
    <title>Masalar - <?php echo escape($restaurantName); ?></title>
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
                            <a class="nav-link text-white active" href="tables.php">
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
                    <h1 class="h2">
                        <?php if ($action === 'add'): ?>
                            Yeni Masa Ekle
                        <?php elseif ($action === 'edit'): ?>
                            Masa Düzenle
                        <?php else: ?>
                            Masalar
                        <?php endif; ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <?php if ($action === 'list'): ?>
                        <div class="btn-group me-2">
                            <a href="tables.php?action=add" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus me-1"></i>Yeni Masa
                            </a>
                            <button type="button" class="btn btn-sm btn-success" onclick="downloadAllQRCodes()">
                                <i class="fas fa-download me-1"></i>Tüm QR Kodları
                            </button>
                        </div>
                        <?php else: ?>
                        <a href="tables.php" class="btn btn-sm btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Listeye Dön
                        </a>
                        <?php endif; ?>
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

                <?php if ($action === 'add' || $action === 'edit'): ?>
                <!-- Masa Ekleme/Düzenleme Formu -->
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="table_number" class="form-label">Masa Numarası <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="table_number" name="table_number" 
                                               value="<?php echo escape($table['table_number'] ?? $_POST['table_number'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Benzersiz bir numara olmalıdır (örn: 1, A1, VIP1)</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="table_name" class="form-label">Masa Adı <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="table_name" name="table_name" 
                                               value="<?php echo escape($table['table_name'] ?? $_POST['table_name'] ?? ''); ?>" 
                                               required>
                                        <div class="form-text">Müşterilere görünecek ad (örn: Masa 1, VIP Masa)</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                                   <?php echo (($table['is_active'] ?? 1) || isset($_POST['is_active'])) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">
                                                Aktif
                                            </label>
                                        </div>
                                        <div class="form-text">Pasif masalar müşteriler tarafından görülmez</div>
                                    </div>
                                </div>
                            </div>

                            <?php if (isset($table['qr_code']) && $table['qr_code']): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Mevcut QR Kod</label>
                                        <div class="border rounded p-3 text-center bg-light">
                                            <img src="../<?php echo escape($table['qr_code']); ?>" 
                                                 class="img-fluid" style="max-width: 200px;">
                                            <div class="mt-2">
                                                <a href="../<?php echo escape($table['qr_code']); ?>" 
                                                   download="masa_<?php echo escape($table['table_number']); ?>_qr.png" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-download me-1"></i>İndir
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="tables.php" class="btn btn-secondary me-md-2">İptal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $action === 'add' ? 'Masa Ekle' : 'Güncelle'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php else: ?>
                <!-- Masa Listesi -->
                <?php if (empty($tables)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-table fa-3x text-muted mb-3"></i>
                    <h4>Henüz Masa Yok</h4>
                    <p class="text-muted">İlk masanızı eklemek için başlayın.</p>
                    <a href="tables.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>İlk Masayı Ekle
                    </a>
                </div>
                <?php else: ?>
                <div class="row">
                    <?php foreach ($tables as $table): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="fas fa-table me-2"></i>
                                    <?php echo escape($table['table_name']); ?>
                                </h6>
                                <?php if ($table['is_active']): ?>
                                <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                <span class="badge bg-secondary">Pasif</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <strong>Numara:</strong><br>
                                        <?php echo escape($table['table_number']); ?>
                                    </div>
                                    <div class="col-6">
                                        <strong>Toplam Sipariş:</strong><br>
                                        <?php echo $table['total_orders']; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Toplam Gelir:</strong><br>
                                    <span class="h6 text-success"><?php echo formatPrice($table['total_revenue']); ?></span>
                                </div>

                                <?php if ($table['qr_code']): ?>
                                <div class="text-center mb-3">
                                    <img src="../<?php echo escape($table['qr_code']); ?>" 
                                         class="img-fluid border rounded" style="max-width: 150px;">
                                </div>
                                <?php endif; ?>

                                <div class="text-center">
                                    <small class="text-muted">
                                        <?php echo SITE_URL; ?>/tables/table.php?table=<?php echo urlencode($table['table_number']); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row g-2">
                                    <div class="col-4">
                                        <a href="tables.php?action=edit&id=<?php echo $table['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary w-100" title="Düzenle">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                    <div class="col-4">
                                        <?php if ($table['qr_code']): ?>
                                        <a href="../<?php echo escape($table['qr_code']); ?>" 
                                           download="masa_<?php echo escape($table['table_number']); ?>_qr.png" 
                                           class="btn btn-sm btn-outline-success w-100" title="QR İndir">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary w-100" disabled>
                                            <i class="fas fa-qrcode"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-4">
                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" 
                                                onclick="deleteTable(<?php echo $table['id']; ?>, '<?php echo escape($table['table_name']); ?>')" 
                                                title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteTable(id, name) {
            if (confirm(`"${name}" adlı masayı silmek istediğinizden emin misiniz?\n\nDikkat: Bu masaya ait siparişler varsa masa silinemez.`)) {
                window.location.href = `tables.php?delete=1&id=${id}`;
            }
        }

        function downloadAllQRCodes() {
            // Tüm QR kodları zip olarak indirme
            window.open('../api/download_qr_codes.php', '_blank');
        }

        // Masa numarası otomatik doldurma
        document.getElementById('table_number')?.addEventListener('input', function(e) {
            const tableNumber = e.target.value;
            const tableNameField = document.getElementById('table_name');
            
            if (tableNumber && !tableNameField.value) {
                tableNameField.value = 'Masa ' + tableNumber;
            }
        });

        // Form doğrulama
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const tableNumber = document.getElementById('table_number').value.trim();
            const tableName = document.getElementById('table_name').value.trim();
            
            if (!tableNumber) {
                e.preventDefault();
                alert('Masa numarası gereklidir');
                document.getElementById('table_number').focus();
                return;
            }
            
            if (!tableName) {
                e.preventDefault();
                alert('Masa adı gereklidir');
                document.getElementById('table_name').focus();
                return;
            }
        });
    </script>
</body>
</html>