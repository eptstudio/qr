<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Zaten giriş yapmışsa dashboard'a yönlendir
if (checkSession()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// Login işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Kullanıcı adı ve şifre gereklidir';
    } else {
        $result = loginUser($username, $password);
        if ($result['success']) {
            header('Location: dashboard.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

// URL'den gelen mesajları kontrol et
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'unauthorized':
            $error = 'Bu sayfaya erişim yetkiniz yok';
            break;
        case 'session_expired':
            $error = 'Oturumunuz sona erdi, lütfen tekrar giriş yapın';
            break;
    }
}

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'logout':
            $success = 'Başarıyla çıkış yaptınız';
            break;
    }
}

$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Girişi - <?php echo escape($restaurantName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .logo-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card login-card border-0">
                    <!-- Logo Section -->
                    <div class="logo-section text-white text-center py-4">
                        <i class="fas fa-shield-alt fa-3x mb-3"></i>
                        <h4 class="fw-bold mb-1">Admin Paneli</h4>
                        <p class="mb-0"><?php echo escape($restaurantName); ?></p>
                    </div>

                    <!-- Login Form -->
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo escape($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo escape($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label fw-bold">
                                    <i class="fas fa-user me-2"></i>
                                    Kullanıcı Adı
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       id="username" 
                                       name="username" 
                                       value="<?php echo escape($_POST['username'] ?? ''); ?>"
                                       required 
                                       autofocus>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label fw-bold">
                                    <i class="fas fa-lock me-2"></i>
                                    Şifre
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control form-control-lg" 
                                           id="password" 
                                           name="password" 
                                           required>
                                    <button class="btn btn-outline-secondary" 
                                            type="button" 
                                            onclick="togglePassword()">
                                        <i class="fas fa-eye" id="passwordToggleIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    Giriş Yap
                                </button>
                            </div>
                        </form>

                        <div class="text-center">
                            <hr class="my-4">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Giriş yapmakta sorun yaşıyorsanız sistem yöneticisi ile iletişime geçin
                            </small>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="card-footer bg-light text-center border-0" style="border-radius: 0 0 15px 15px;">
                        <small class="text-muted">
                            &copy; <?php echo date('Y'); ?> <?php echo escape($restaurantName); ?> - 
                            <a href="../" class="text-decoration-none">Ana Sayfaya Dön</a>
                        </small>
                    </div>
                </div>

                <!-- Demo Bilgileri -->
                <div class="text-center mt-4">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Demo Giriş Bilgileri:</strong><br>
                        Kullanıcı Adı: <code>admin</code><br>
                        Şifre: <code>password</code>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('passwordToggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }

        // Form submit olduğunda loading göster
        document.querySelector('form').addEventListener('submit', function() {
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalHtml = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Giriş Yapılıyor...';
            submitBtn.disabled = true;
            
            // Eğer hata varsa butonu geri yükle
            setTimeout(function() {
                if (document.querySelector('.alert-danger')) {
                    submitBtn.innerHTML = originalHtml;
                    submitBtn.disabled = false;
                }
            }, 3000);
        });

        // Enter tuşuna basıldığında form'u submit et
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.querySelector('form').submit();
            }
        });
    </script>
</body>
</html>