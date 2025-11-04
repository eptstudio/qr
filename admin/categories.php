<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

$action = $_GET['action'] ?? 'list';
$categoryId = intval($_GET['id'] ?? 0);

// Kategori ekleme/düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    
    if (empty($name)) $errors[] = 'Kategori adı gereklidir';
    
    // Kategori adı benzersizlik kontrolü
    if (!empty($name)) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
        $stmt->execute([$name, $categoryId]);
        if ($stmt->fetch()) {
            $errors[] = 'Bu kategori adı zaten kullanılıyor';
        }
    }
    
    if (empty($errors)) {
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO categories (name, description, sort_order, is_active) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$name, $description, $sortOrder, $isActive]);
                setFlashMessage('Kategori başarıyla eklendi', 'success');
            } else {
                $stmt = $pdo->prepare("
                    UPDATE categories 
                    SET name = ?, description = ?, sort_order = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $description, $sortOrder, $isActive, $categoryId]);
                setFlashMessage('Kategori başarıyla güncellendi', 'success');
            }
            
            header('Location: categories.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'Veritabanı hatası';
        }
    }
}

// Kategori silme
if (isset($_GET['delete']) && $_GET['delete'] === '1' && $categoryId > 0) {
    try {
        // Önce bu kategoride ürün var mı kontrol et
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        $productCount = $stmt->fetch()['count'];
        
        if ($productCount > 0) {
            setFlashMessage('Bu kategoride ürünler olduğu için silinemez. Önce ürünleri başka kategoriye taşıyın.', 'danger');
        } else {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            setFlashMessage('Kategori başarıyla silindi', 'success');
        }
    } catch (PDOException $e) {
        setFlashMessage('Kategori silinemedi', 'danger');
    }
    header('Location: categories.php');
    exit();
}

// Düzenleme için kategori bilgilerini getir
if ($action === 'edit' && $categoryId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        $category = $stmt->fetch();
        if (!$category) {
            header('Location: categories.php');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: categories.php');
        exit();
    }
} elseif ($action === 'list') {
    // Kategori listesi
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, COUNT(p.id) as product_count 
            FROM categories c 
            LEFT JOIN products p ON c.id = p.category_id 
            GROUP BY c.id 
            ORDER BY c.sort_order, c.name
        ");
        $stmt->execute();
        $categories = $stmt->fetchAll();
    } catch (PDOException $e) {
        $categories = [];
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
    <title>Kategoriler - <?php echo escape($restaurantName); ?></title>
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
                            <a class="nav-link text-white active" href="categories.php">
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
                            Yeni Kategori Ekle
                        <?php elseif ($action === 'edit'): ?>
                            Kategori Düzenle
                        <?php else: ?>
                            Kategoriler
                        <?php endif; ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <?php if ($action === 'list'): ?>
                        <a href="categories.php?action=add" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-1"></i>Yeni Kategori
                        </a>
                        <?php else: ?>
                        <a href="categories.php" class="btn btn-sm btn-secondary">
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
                <!-- Kategori Ekleme/Düzenleme Formu -->
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Kategori Adı <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo escape($category['name'] ?? $_POST['name'] ?? ''); ?>" 
                                               required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Açıklama</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($category['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                                        <div class="form-text">Kategori hakkında kısa açıklama (opsiyonel)</div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="sort_order" class="form-label">Sıralama</label>
                                        <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                               value="<?php echo $category['sort_order'] ?? $_POST['sort_order'] ?? 0; ?>">
                                        <div class="form-text">Düşük numara önce görünür</div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                                   <?php echo (($category['is_active'] ?? 1) || isset($_POST['is_active'])) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">
                                                Aktif
                                            </label>
                                        </div>
                                        <div class="form-text">Pasif kategoriler menüde görünmez</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="categories.php" class="btn btn-secondary me-md-2">İptal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $action === 'add' ? 'Kategori Ekle' : 'Güncelle'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php else: ?>
                <!-- Kategori Listesi -->
                <?php if (empty($categories)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                    <h4>Henüz Kategori Yok</h4>
                    <p class="text-muted">İlk kategorinizi eklemek için başlayın.</p>
                    <a href="categories.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>İlk Kategoriyi Ekle
                    </a>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Sıra</th>
                                        <th>Kategori Adı</th>
                                        <th>Açıklama</th>
                                        <th>Ürün Sayısı</th>
                                        <th>Durum</th>
                                        <th style="width: 150px;">İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody id="categoriesTable">
                                    <?php foreach ($categories as $category): ?>
                                    <tr data-id="<?php echo $category['id']; ?>">
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $category['sort_order']; ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo escape($category['name']); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($category['description']): ?>
                                                <?php echo escape(substr($category['description'], 0, 100)); ?>
                                                <?php echo strlen($category['description']) > 100 ? '...' : ''; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $category['product_count']; ?> ürün</span>
                                        </td>
                                        <td>
                                            <?php if ($category['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">Pasif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="categories.php?action=edit&id=<?php echo $category['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Düzenle">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-outline-secondary" 
                                                        onclick="changeOrder(<?php echo $category['id']; ?>, 'up')" 
                                                        title="Yukarı Taşı">
                                                    <i class="fas fa-arrow-up"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary" 
                                                        onclick="changeOrder(<?php echo $category['id']; ?>, 'down')" 
                                                        title="Aşağı Taşı">
                                                    <i class="fas fa-arrow-down"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo escape($category['name']); ?>', <?php echo $category['product_count']; ?>)" 
                                                        title="Sil">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bilgilendirme -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Bilgilendirme</h6>
                            <ul class="mb-0">
                                <li>Kategoriler menüde sıralama numarasına göre görünür</li>
                                <li>Pasif kategoriler ve ürünleri müşteriler tarafından görülmez</li>
                                <li>Kategori silmek için önce içindeki tüm ürünleri başka kategoriye taşımanız gerekir</li>
                                <li>Sıralama değiştirmek için yukarı/aşağı okları kullanabilirsiniz</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteCategory(id, name, productCount) {
            let message = `"${name}" adlı kategoriyi silmek istediğinizden emin misiniz?`;
            
            if (productCount > 0) {
                message += `\n\nDikkat: Bu kategoride ${productCount} ürün bulunmaktadır. Önce bu ürünleri başka kategoriye taşımanız gerekir.`;
                alert(message);
                return;
            }
            
            if (confirm(message)) {
                window.location.href = `categories.php?delete=1&id=${id}`;
            }
        }

        function changeOrder(id, direction) {
            fetch('../api/change_category_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    category_id: id,
                    direction: direction
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Sıralama değiştirilemedi');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu');
            });
        }

        // Form doğrulama
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            
            if (!name) {
                e.preventDefault();
                alert('Kategori adı gereklidir');
                document.getElementById('name').focus();
                return;
            }
        });

        // Drag & Drop sıralama (gelecekte eklenebilir)
        // Sortable.create(document.getElementById('categoriesTable'), {
        //     animation: 150,
        //     handle: '.drag-handle',
        //     onEnd: function(evt) {
        //         // Sıralama API'sine gönder
        //     }
        // });
    </script>
</body>
</html>