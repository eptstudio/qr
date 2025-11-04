<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$errorCode = $_GET['code'] ?? '404';
$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');

// Error mesajları
$errorMessages = [
    '403' => [
        'title' => 'Erişim Engellendi',
        'message' => 'Bu sayfaya erişim yetkiniz bulunmamaktadır.',
        'icon' => 'fas fa-ban'
    ],
    '404' => [
        'title' => 'Sayfa Bulunamadı',
        'message' => 'Aradığınız sayfa mevcut değil veya taşınmış olabilir.',
        'icon' => 'fas fa-search'
    ],
    '500' => [
        'title' => 'Sunucu Hatası',
        'message' => 'Beklenmeyen bir hata oluştu. Lütfen daha sonra tekrar deneyin.',
        'icon' => 'fas fa-server'
    ]
];

$error = $errorMessages[$errorCode] ?? $errorMessages['404'];

// HTTP status code ayarla
switch ($errorCode) {
    case '403':
        http_response_code(403);
        break;
    case '404':
        http_response_code(404);
        break;
    case '500':
        http_response_code(500);
        break;
    default:
        http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $error['title']; ?> - <?php echo escape($restaurantName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .error-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .error-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .error-icon {
            font-size: 5rem;
            color: #6c757d;
        }
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            color: var(--primary-color);
            line-height: 1;
        }
    </style>
</head>
<body>
    <div class="error-container d-flex align-items-center justify-content-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8">
                    <div class="error-card p-5 text-center">
                        <!-- Error Icon -->
                        <div class="mb-4">
                            <i class="<?php echo $error['icon']; ?> error-icon"></i>
                        </div>
                        
                        <!-- Error Code -->
                        <div class="error-code mb-3">
                            <?php echo $errorCode; ?>
                        </div>
                        
                        <!-- Error Title -->
                        <h1 class="h2 mb-3 fw-bold text-dark">
                            <?php echo escape($error['title']); ?>
                        </h1>
                        
                        <!-- Error Message -->
                        <p class="text-muted mb-4 lead">
                            <?php echo escape($error['message']); ?>
                        </p>
                        
                        <!-- Actions -->
                        <div class="d-grid gap-2 d-md-block">
                            <a href="index.php" class="btn btn-primary btn-lg me-md-2">
                                <i class="fas fa-home me-2"></i>
                                Ana Sayfaya Dön
                            </a>
                            <button onclick="history.back()" class="btn btn-outline-secondary btn-lg">
                                <i class="fas fa-arrow-left me-2"></i>
                                Geri Git
                            </button>
                        </div>
                        
                        <!-- Additional Help -->
                        <?php if ($errorCode === '404'): ?>
                        <div class="mt-4 pt-4 border-top">
                            <h6 class="text-muted mb-3">Aradığınızı bulamadınız mı?</h6>
                            <div class="row text-center">
                                <div class="col-md-4 mb-2">
                                    <a href="index.php" class="text-decoration-none">
                                        <i class="fas fa-utensils fa-2x text-primary mb-2 d-block"></i>
                                        <small>Menüyü Görüntüle</small>
                                    </a>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <a href="admin/" class="text-decoration-none">
                                        <i class="fas fa-cog fa-2x text-primary mb-2 d-block"></i>
                                        <small>Admin Paneli</small>
                                    </a>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <a href="mailto:info@restaurant.com" class="text-decoration-none">
                                        <i class="fas fa-envelope fa-2x text-primary mb-2 d-block"></i>
                                        <small>İletişim</small>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Restaurant Info -->
                        <div class="mt-4 pt-4 border-top">
                            <h6 class="text-primary mb-2">
                                <i class="fas fa-utensils me-2"></i>
                                <?php echo escape($restaurantName); ?>
                            </h6>
                            <small class="text-muted">
                                Lezzetli yemekler için QR kodunu okutun
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto redirect for some errors (optional)
        <?php if ($errorCode === '500'): ?>
        setTimeout(function() {
            if (confirm('Ana sayfaya yönlendirilmek ister misiniz?')) {
                window.location.href = 'index.php';
            }
        }, 5000);
        <?php endif; ?>
        
        // Log error for debugging (in development)
        console.error('Error <?php echo $errorCode; ?>: <?php echo addslashes($error['message']); ?>');
    </script>
</body>
</html>