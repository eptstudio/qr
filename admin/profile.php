<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAuth();

$currentUser = getCurrentUser();

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        $errors = [];
        
        if (empty($username)) $errors[] = 'Kullanıcı adı gereklidir';
        if (empty($email)) $errors[] = 'E-posta gereklidir';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Geçersiz e-posta adresi';
        
        // Kullanıcı adı benzersizlik kontrolü
        if (!empty($username)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $currentUser['id']]);
            if ($stmt->fetch()) {
                $errors[] = 'Bu kullanıcı adı zaten kullanılıyor';
            }
        }
        
        // E-posta benzersizlik kontrolü
        if (!empty($email)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $currentUser['id']]);
            if ($stmt->fetch()) {
                $errors[] = 'Bu e-posta adresi zaten kullanılıyor';
            }
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $email, $currentUser['id']]);
                
                // Session'ı güncelle
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                setFlashMessage('Profil başarıyla güncellendi', 'success');
                header('Location: profile.php');
                exit();
            } catch (PDOException $e) {
                $errors[] = 'Veritabanı hatası';
            }
        }
    } elseif ($_POST['action'] === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        if (empty($currentPassword)) $errors[] = 'Mevcut şifre gereklidir';
        if (empty($newPassword)) $errors[] = 'Yeni şifre gereklidir';
        if (strlen($newPassword) < 6) $errors[] = 'Yeni şifre en az 6 karakter olmalıdır';
        if ($newPassword !== $confirmPassword) $errors[] = 'Şifreler eşleşmiyor';
        
        if (empty($errors)) {
            $result = changePassword($currentUser['id'], $currentPassword, $newPassword);
            if ($result['success']) {
                setFlashMessage('Şifre başarıyla değiştirildi', 'success');
                header('Location: profile.php');
                exit();
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

// Güncel kullanıcı bilgilerini al
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$currentUser['id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = $currentUser;
}

$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
$flashMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?php echo escape($restaurantName); ?></title>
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
                    <h1 class="h2">Profil Ayarları</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="dashboard.php" class="btn btn-sm btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Dashboard'a Dön
                        </a>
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
                    <!-- Profil Bilgileri -->
                    <div class="col-xl-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-user me-2"></i>Profil Bilgileri
                                </h6>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="mb-3">
                                        <label for="username" class="form-label">
                                            <i class="fas fa-user me-1"></i>Kullanıcı Adı <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo escape($user['username'] ?? $_POST['username'] ?? ''); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>E-posta <span class="text-danger">*</span>
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo escape($user['email'] ?? $_POST['email'] ?? ''); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="role" class="form-label">
                                            <i class="fas fa-shield-alt me-1"></i>Rol
                                        </label>
                                        <input type="text" class="form-control" id="role" 
                                               value="<?php echo escape(ucfirst($user['role'] ?? 'admin')); ?>" readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label for="created_at" class="form-label">
                                            <i class="fas fa-calendar-alt me-1"></i>Kayıt Tarihi
                                        </label>
                                        <input type="text" class="form-control" id="created_at" 
                                               value="<?php echo formatDate($user['created_at'] ?? ''); ?>" readonly>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>
                                            Profili Güncelle
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Şifre Değiştirme -->
                    <div class="col-xl-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-lock me-2"></i>Şifre Değiştir
                                </h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="passwordForm">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">
                                            <i class="fas fa-key me-1"></i>Mevcut Şifre <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="current_password" 
                                                   name="current_password" required>
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('current_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">
                                            <i class="fas fa-lock me-1"></i>Yeni Şifre <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="new_password" 
                                                   name="new_password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('new_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="form-text">En az 6 karakter olmalıdır</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">
                                            <i class="fas fa-lock me-1"></i>Yeni Şifre (Tekrar) <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirm_password" 
                                                   name="confirm_password" required minlength="6">
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-key me-1"></i>
                                            Şifreyi Değiştir
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Güvenlik Bilgileri -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-shield-alt me-2"></i>Güvenlik Bilgileri
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Son Giriş</h6>
                                        <p class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('d.m.Y H:i', $_SESSION['login_time'] ?? time()); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Oturum Süresi</h6>
                                        <p class="text-muted">
                                            <i class="fas fa-hourglass-half me-1"></i>
                                            <?php echo gmdate('H:i:s', time() - ($_SESSION['login_time'] ?? time())); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-2"></i>Güvenlik Önerileri</h6>
                                    <ul class="mb-0">
                                        <li>Güçlü bir şifre kullanın (büyük/küçük harf, rakam ve özel karakter)</li>
                                        <li>Şifrenizi düzenli olarak değiştirin</li>
                                        <li>Şifrenizi başkalarıyla paylaşmayın</li>
                                        <li>İş bittiğinde mutlaka çıkış yapın</li>
                                    </ul>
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
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.parentElement.querySelector('button');
            const icon = button.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Şifre doğrulama
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Yeni şifreler eşleşmiyor');
                document.getElementById('confirm_password').focus();
                return;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Yeni şifre en az 6 karakter olmalıdır');
                document.getElementById('new_password').focus();
                return;
            }
        });

        // Şifre gücü kontrolü
        document.getElementById('new_password').addEventListener('input', function(e) {
            const password = e.target.value;
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            const strengthText = ['Çok Zayıf', 'Zayıf', 'Orta', 'Güçlü', 'Çok Güçlü'][strength];
            const strengthColor = ['danger', 'warning', 'info', 'success', 'success'][strength];
            
            // Şifre gücü göstergesi eklenebilir
        });

        // Form değişiklik uyarısı
        let formChanged = false;
        
        document.querySelectorAll('input').forEach(element => {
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

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                formChanged = false;
            });
        });
    </script>
</body>
</html>