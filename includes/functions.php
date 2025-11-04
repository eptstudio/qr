<?php
// Enhanced Restaurant System - Helper Functions

/**
 * Güvenli çıktı için HTML karakterlerini encode eder
 */
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Kullanıcının rolünü kontrol eder
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Kullanıcının admin olup olmadığını kontrol eder
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Kullanıcının mutfak personeli olup olmadığını kontrol eder
 */
function isKitchen() {
    return hasRole('kitchen');
}

/**
 * Kullanıcının garson olup olmadığını kontrol eder
 */
function isWaiter() {
    return hasRole('waiter');
}

/**
 * Admin veya belirli rol kontrolü
 */
function requireRole($allowedRoles) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => 'Oturum bulunamadı'], 401);
        } else {
            header('Location: index.php?error=unauthorized');
            exit();
        }
    }
    
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => 'Yetkisiz erişim'], 403);
        } else {
            header('Location: index.php?error=unauthorized');
            exit();
        }
    }
}

/**
 * Admin giriş kontrolü
 */
function requireAdmin() {
    requireRole(['admin']);
}

/**
 * Mutfak erişim kontrolü
 */
function requireKitchen() {
    requireRole(['admin', 'kitchen']);
}

/**
 * Garson erişim kontrolü  
 */
function requireWaiter() {
    requireRole(['admin', 'waiter']);
}

/**
 * Dosya yükleme fonksiyonu (geliştirilmiş)
 */
function uploadFile($file, $uploadDir = '../uploads/', $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Geçersiz dosya parametresi'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Dosya boyutu çok büyük (server limit)',
            UPLOAD_ERR_FORM_SIZE => 'Dosya boyutu çok büyük (form limit)',
            UPLOAD_ERR_PARTIAL => 'Dosya kısmen yüklendi',
            UPLOAD_ERR_NO_FILE => 'Dosya seçilmedi',
            UPLOAD_ERR_NO_TMP_DIR => 'Geçici klasör bulunamadı',
            UPLOAD_ERR_CANT_WRITE => 'Dosya yazılamadı',
            UPLOAD_ERR_EXTENSION => 'Dosya uzantısı engellendi'
        ];
        return ['success' => false, 'message' => $errors[$file['error']] ?? 'Bilinmeyen yükleme hatası'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Dosya boyutu çok büyük (max: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)'];
    }

    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Geçersiz dosya türü. İzin verilen: ' . implode(', ', $allowedTypes)];
    }

    // Güvenlik kontrolü: Dosya içeriğini kontrol et
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Dosya içeriği geçersiz'];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($extension, $allowedExtensions)) {
        return ['success' => false, 'message' => 'Geçersiz dosya uzantısı'];
    }

    $filename = uniqid() . '_' . time() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return ['success' => false, 'message' => 'Upload klasörü oluşturulamadı'];
        }
    }

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        // Resim boyutunu optimize et
        optimizeImage($uploadPath, $extension);
        return ['success' => true, 'filename' => $filename, 'path' => $uploadPath];
    }

    return ['success' => false, 'message' => 'Dosya kaydedilemedi'];
}

/**
 * Resim optimizasyonu
 */
function optimizeImage($imagePath, $extension, $maxWidth = 800, $quality = 85) {
    if (!extension_loaded('gd')) {
        return false;
    }

    $imageInfo = getimagesize($imagePath);
    if (!$imageInfo) return false;
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Zaten küçükse optimize etme
    if ($width <= $maxWidth) return true;
    
    $newHeight = ($height * $maxWidth) / $width;
    
    // Kaynak resmi oluştur
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $source = imagecreatefromjpeg($imagePath);
            break;
        case 'png':
            $source = imagecreatefrompng($imagePath);
            break;
        case 'gif':
            $source = imagecreatefromgif($imagePath);
            break;
        case 'webp':
            $source = imagecreatefromwebp($imagePath);
            break;
        default:
            return false;
    }
    
    if (!$source) return false;
    
    // Yeni resim oluştur
    $destination = imagecreatetruecolor($maxWidth, $newHeight);
    
    // PNG ve GIF için şeffaflığı koru
    if ($extension === 'png' || $extension === 'gif') {
        imagealphablending($destination, false);
        imagesavealpha($destination, true);
        $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
        imagefill($destination, 0, 0, $transparent);
    }
    
    // Resmi yeniden boyutlandır
    imagecopyresampled($destination, $source, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
    
    // Kaydet
    $result = false;
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $result = imagejpeg($destination, $imagePath, $quality);
            break;
        case 'png':
            $result = imagepng($destination, $imagePath, 9);
            break;
        case 'gif':
            $result = imagegif($destination, $imagePath);
            break;
        case 'webp':
            $result = imagewebp($destination, $imagePath, $quality);
            break;
    }
    
    imagedestroy($source);
    imagedestroy($destination);
    
    return $result;
}

/**
 * Fiyat formatı (geliştirilmiş)
 */
function formatPrice($price, $currency = null) {
    if ($currency === null) {
        $currency = getSetting('currency', 'TL');
    }
    return number_format($price, 2, ',', '.') . ' ' . $currency;
}

/**
 * Tarih formatı (geliştirilmiş)
 */
function formatDate($date, $format = 'd.m.Y H:i') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

/**
 * Zaman farkı hesaplama
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Az önce';
    if ($time < 3600) return floor($time/60) . ' dakika önce';
    if ($time < 86400) return floor($time/3600) . ' saat önce';
    if ($time < 2592000) return floor($time/86400) . ' gün önce';
    
    return formatDate($datetime);
}

/**
 * Sipariş durumu çeviri (geliştirilmiş)
 */
function getOrderStatus($status) {
    $statuses = [
        'pending' => 'Bekliyor',
        'confirmed' => 'Onaylandı',
        'preparing' => 'Hazırlanıyor',
        'ready' => 'Hazır',
        'served' => 'Servis Edildi',
        'paid' => 'Ödendi',
        'cancelled' => 'İptal'
    ];
    return $statuses[$status] ?? $status;
}

/**
 * Sipariş durumu badge class (geliştirilmiş)
 */
function getStatusBadgeClass($status) {
    $classes = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-primary',
        'preparing' => 'bg-info',
        'ready' => 'bg-success',
        'served' => 'bg-success',
        'paid' => 'bg-dark',
        'cancelled' => 'bg-danger'
    ];
    return $classes[$status] ?? 'bg-secondary';
}

/**
 * Kullanıcı rolü çeviri
 */
function getRoleText($role) {
    $roles = [
        'admin' => 'Yönetici',
        'kitchen' => 'Mutfak',
        'waiter' => 'Garson'
    ];
    return $roles[$role] ?? $role;
}

/**
 * Masa durumu çeviri
 */
function getTableStatus($status) {
    $statuses = [
        'available' => 'Müsait',
        'occupied' => 'Dolu',
        'reserved' => 'Rezerve',
        'maintenance' => 'Bakımda'
    ];
    return $statuses[$status] ?? $status;
}

/**
 * Masa durumu badge class
 */
function getTableStatusBadgeClass($status) {
    $classes = [
        'available' => 'bg-success',
        'occupied' => 'bg-danger',
        'reserved' => 'bg-warning text-dark',
        'maintenance' => 'bg-secondary'
    ];
    return $classes[$status] ?? 'bg-secondary';
}

/**
 * QR kod oluşturma (geliştirilmiş)
 */
function generateQRCode($text, $filename, $size = 8) {
    require_once __DIR__ . '/../vendor/phpqrcode/qrlib.php';
    
    $qrDir = __DIR__ . '/../uploads/qrcodes/';
    if (!is_dir($qrDir)) {
        mkdir($qrDir, 0755, true);
    }
    
    $filePath = $qrDir . $filename;
    
    try {
        QRcode::png($text, $filePath, QR_ECLEVEL_M, $size, 2);
        return 'uploads/qrcodes/' . $filename;
    } catch (Exception $e) {
        error_log("QR Code generation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Sipariş numarası oluştur
 */
function generateOrderNumber($orderId = null) {
    $date = date('Ymd');
    $id = $orderId ?? time();
    return 'ORD' . $date . str_pad($id, 4, '0', STR_PAD_LEFT);
}

/**
 * JSON response gönderme (geliştirilmiş)
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    
    if (is_array($data) && !isset($data['timestamp'])) {
        $data['timestamp'] = time();
    }
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * AJAX request kontrolü
 */
function isAjax() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * CSRF token oluşturma
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token doğrulama
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sayfalama için limit ve offset hesaplama
 */
function getPagination($page, $perPage = 10) {
    $page = max(1, intval($page));
    $offset = ($page - 1) * $perPage;
    return ['limit' => $perPage, 'offset' => $offset, 'page' => $page];
}

/**
 * Flash mesaj sistemi
 */
function setFlashMessage($message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type,
        'timestamp' => time()
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Ayar değeri getirme (geliştirilmiş)
 */
function getSetting($key, $default = '') {
    global $pdo;
    static $settings_cache = [];
    
    if (isset($settings_cache[$key])) {
        return $settings_cache[$key];
    }
    
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        $value = $result ? $result['setting_value'] : $default;
        $settings_cache[$key] = $value;
        
        return $value;
    } catch (PDOException $e) {
        error_log("Settings error: " . $e->getMessage());
        return $default;
    }
}

/**
 * Ayar değeri güncelleme (geliştirilmiş)
 */
function updateSetting($key, $value, $type = 'text', $description = '', $category = 'general') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value, setting_type, description, category) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                setting_type = VALUES(setting_type),
                description = VALUES(description),
                category = VALUES(category)
        ");
        return $stmt->execute([$key, $value, $type, $description, $category]);
    } catch (PDOException $e) {
        error_log("Update setting error: " . $e->getMessage());
        return false;
    }
}

/**
 * Bildirim oluştur
 */
function createNotification($type, $title, $message, $targetRole = 'all', $orderId = null, $targetUserId = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (type, title, message, order_id, target_role, target_user_id) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$type, $title, $message, $orderId, $targetRole, $targetUserId]);
    } catch (PDOException $e) {
        error_log("Notification error: " . $e->getMessage());
        return false;
    }
}

/**
 * Sipariş durumu güncelleme ve bildirim
 */
function updateOrderStatus($orderId, $newStatus, $userId = null) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Siparişi güncelle
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);
        
        // Sipariş bilgilerini al
        $stmt = $pdo->prepare("
            SELECT o.*, t.table_name 
            FROM orders o 
            JOIN tables t ON o.table_id = t.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        // Bildirim oluştur
        $notifications = [
            'confirmed' => [
                'title' => 'Sipariş Onaylandı',
                'message' => $order['table_name'] . ' - Sipariş #' . $order['order_number'] . ' onaylandı',
                'target' => 'kitchen'
            ],
            'preparing' => [
                'title' => 'Sipariş Hazırlanıyor',
                'message' => $order['table_name'] . ' - Sipariş hazırlanmaya başlandı',
                'target' => 'waiter'
            ],
            'ready' => [
                'title' => 'Sipariş Hazır',
                'message' => $order['table_name'] . ' - Sipariş servise hazır!',
                'target' => 'waiter'
            ],
            'served' => [
                'title' => 'Sipariş Servis Edildi',
                'message' => $order['table_name'] . ' - Sipariş teslim edildi',
                'target' => 'admin'
            ]
        ];
        
        if (isset($notifications[$newStatus])) {
            $notif = $notifications[$newStatus];
            createNotification(
                'order_' . $newStatus,
                $notif['title'],
                $notif['message'],
                $notif['target'],
                $orderId
            );
        }
        
        $pdo->commit();
        return true;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Update order status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Logaritma için log dosyası yazma
 */
function writeLog($message, $level = 'INFO') {
    $logFile = __DIR__ . '/../logs/app.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $userId = $_SESSION['user_id'] ?? 'guest';
    $userRole = $_SESSION['role'] ?? 'unknown';
    
    $logMessage = "[{$timestamp}] [{$level}] [User: {$userId}] [Role: {$userRole}] {$message}" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * Resim URL'sini güvenli hale getir
 */
function getImageUrl($imageName, $default = '/assets/images/no-image.png') {
    if (empty($imageName)) {
        return $default;
    }
    
    $imagePath = __DIR__ . '/../uploads/' . $imageName;
    if (file_exists($imagePath)) {
        return UPLOAD_URL . $imageName;
    }
    
    return $default;
}

/**
 * Kullanıcı son aktivitesini güncelle
 */
function updateUserActivity($userId = null) {
    global $pdo;
    
    $userId = $userId ?? ($_SESSION['user_id'] ?? null);
    if (!$userId) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        return $stmt->execute([$userId]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Güvenli redirect
 */
function safeRedirect($url, $statusCode = 302) {
    // Sadece yerel URL'lere izin ver
    if (!preg_match('/^\/|^https?:\/\/' . preg_quote($_SERVER['HTTP_HOST'], '/') . '/', $url)) {
        $url = '/';
    }
    
    header("Location: $url", true, $statusCode);
    exit();
}
?>