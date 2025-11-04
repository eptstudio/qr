<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

$action = $_GET['action'] ?? 'list';
$productId = intval($_GET['id'] ?? 0);

// Ürün ekleme/düzenleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    
    $errors = [];
    
    if (empty($name)) $errors[] = 'Ürün adı gereklidir';
    if ($price <= 0) $errors[] = 'Geçerli bir fiyat giriniz';
    if ($categoryId <= 0) $errors[] = 'Kategori seçiniz';
    
    if (empty($errors)) {
        try {
            $imageName = '';
            
            // Resim yükleme
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile($_FILES['image'], '../uploads/');
                if ($uploadResult['success']) {
                    $imageName = $uploadResult['filename'];
                } else {
                    $errors[] = $uploadResult['message'];
                }
            }
            
            if (empty($errors)) {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("
                        INSERT INTO products (name, description, price, category_id, image, is_available, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$name, $description, $price, $categoryId, $imageName, $isAvailable, $sortOrder]);
                    setFlashMessage('Ürün başarıyla eklendi', 'success');
                } else {
                    $updateQuery = "
                        UPDATE products 
                        SET name = ?, description = ?, price = ?, category_id = ?, is_available = ?, sort_order = ?";
                    $params = [$name, $description, $price, $categoryId, $isAvailable, $sortOrder];
                    
                    if ($imageName) {
                        $updateQuery .= ", image = ?";
                        $params[] = $imageName;
                    }
                    
                    $updateQuery .= " WHERE id = ?";
                    $params[] = $productId;
                    
                    $stmt = $pdo->prepare($updateQuery);
                    $stmt->execute($params);
                    setFlashMessage('Ürün başarıyla güncellendi', 'success');
                }
                
                header('Location: products.php');
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = 'Veritabanı hatası';
        }
    }
}

// Ürün silme
if (isset($_GET['delete']) && $_GET['delete'] === '1' && $productId > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        setFlashMessage('Ürün başarıyla silindi', 'success');
    } catch (PDOException $e) {
        setFlashMessage('Ürün silinemedi', 'danger');
    }
    header('Location: products.php');
    exit();
}

// Kategorileri getir
try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Ürün listesi veya düzenleme için ürün bilgilerini getir
if ($action === 'edit' && $productId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) {
            header('Location: products.php');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: products.php');
        exit();
    }
} elseif ($action === 'list') {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY c.sort_order, p.sort_order, p.name
        ");
        $stmt->execute();
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $products = [];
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
    <title>Ürünler - <?php echo escape($restaurantName); ?></title>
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
                            <a class="nav-link text-white active" href="products.php">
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
                    <h1 class="h2">
                        <?php if ($action === 'add'): ?>
                            Yeni Ürün Ekle
                        <?php elseif ($action === 'edit'): ?>
                            Ürün Düzenle
                        <?php else: ?>
                            Ürünler
                        <?php endif; ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <?php if ($action === 'list'): ?>
                        <a href="products.php?action=add" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-1"></i>Yeni Ürün
                        </a>
                        <?php else: ?>
                        <a href="products.php" class="btn btn-sm btn-secondary">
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
                <!-- Ürün Ekleme/Düzenleme Formu -->
                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo escape($product['name'] ?? $_POST['name'] ?? ''); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Açıklama</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo escape($product['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="price" class="form-label">Fiyat <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" class="form-control" id="price" name="price" 
                                                           value="<?php echo $product['price'] ?? $_POST['price'] ?? ''; ?>" required>
                                                    <span class="input-group-text"><?php echo getSetting('currency', 'TL'); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="category_id" class="form-label">Kategori <span class="text-danger">*</span></label>
                                                <select class="form-select" id="category_id" name="category_id" required>
                                                    <option value="">Kategori Seçin</option>
                                                    <?php foreach ($categories as $category): ?>
                                                    <option value="<?php echo $category['id']; ?>" 
                                                            <?php echo (($product['category_id'] ?? $_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>>
                                                        <?php echo escape($category['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="sort_order" class="form-label">Sıralama</label>
                                                <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                                       value="<?php echo $product['sort_order'] ?? $_POST['sort_order'] ?? 0; ?>">
                                                <div class="form-text">Düşük numara önce görünür</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3 pt-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="is_available" name="is_available" 
                                                           <?php echo (($product['is_available'] ?? 1) || isset($_POST['is_available'])) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="is_available">
                                                        Aktif/Mevcut
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="image" class="form-label">Ürün Resmi</label>
                                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                        <div class="form-text">Maksimum 5MB, JPG/PNG/GIF formatında</div>
                                        
                                        <?php if (isset($product['image']) && $product['image']): ?>
                                        <div class="mt-3">
                                            <p class="text-muted">Mevcut resim:</p>
                                            <img src="../uploads/<?php echo escape($product['image']); ?>" 
                                                 class="img-thumbnail" style="max-width: 200px;">
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="products.php" class="btn btn-secondary me-md-2">İptal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $action === 'add' ? 'Ürün Ekle' : 'Güncelle'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php else: ?>
                <!-- Ürün Listesi -->
                <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-utensils fa-3x text-muted mb-3"></i>
                    <h4>Henüz Ürün Yok</h4>
                    <p class="text-muted">İlk ürününüzü eklemek için başlayın.</p>
                    <a href="products.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>İlk Ürünü Ekle
                    </a>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width: 80px;">Resim</th>
                                        <th>Ürün Adı</th>
                                        <th>Kategori</th>
                                        <th>Fiyat</th>
                                        <th>Durum</th>
                                        <th style="width: 150px;">İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <?php if ($product['image']): ?>
                                            <img src="../uploads/<?php echo escape($product['image']); ?>" 
                                                 class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                            <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px; border-radius: 8px;">
                                                <i class="fas fa-image text-muted"></i>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo escape($product['name']); ?></strong>
                                            <?php if ($product['description']): ?>
                                            <br><small class="text-muted"><?php echo escape(substr($product['description'], 0, 100)); ?><?php echo strlen($product['description']) > 100 ? '...' : ''; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo escape($product['category_name'] ?? 'Kategori Yok'); ?></td>
                                        <td><strong><?php echo formatPrice($product['price']); ?></strong></td>
                                        <td>
                                            <?php if ($product['is_available']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">Pasif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Düzenle">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo escape($product['name']); ?>')" 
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
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteProduct(id, name) {
            if (confirm(`"${name}" adlı ürünü silmek istediğinizden emin misiniz?`)) {
                window.location.href = `products.php?delete=1&id=${id}`;
            }
        }

        // Resim önizleme
        document.getElementById('image')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Mevcut önizleme varsa kaldır
                    const existingPreview = document.getElementById('imagePreview');
                    if (existingPreview) {
                        existingPreview.remove();
                    }
                    
                    // Yeni önizleme oluştur
                    const preview = document.createElement('div');
                    preview.id = 'imagePreview';
                    preview.className = 'mt-3';
                    preview.innerHTML = `
                        <p class="text-muted">Önizleme:</p>
                        <img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px;">
                    `;
                    
                    // File input'un sonrasına ekle
                    e.target.parentNode.appendChild(preview);
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>