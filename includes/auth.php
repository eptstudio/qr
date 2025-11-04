<?php
// Kimlik doğrulama sistemi

/**
 * Kullanıcı girişi
 */
function loginUser($username, $password) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT id, username, password, email, role FROM users WHERE username = ? AND role = 'admin'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            return ['success' => true, 'message' => 'Giriş başarılı'];
        }
        
        return ['success' => false, 'message' => 'Geçersiz kullanıcı adı veya şifre'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Veritabanı hatası'];
    }
}

/**
 * Kullanıcı çıkışı
 */
function logoutUser() {
    session_destroy();
    session_start();
    return true;
}

/**
 * Oturum geçerlilik kontrolü
 */
function checkSession() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
        return false;
    }
    
    // Oturum süresi kontrolü
    if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
        logoutUser();
        return false;
    }
    
    // Oturum süresini yenile
    $_SESSION['login_time'] = time();
    return true;
}

/**
 * Şifre hashleme
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Kullanıcı oluşturma
 */
function createUser($username, $password, $email, $role = 'admin') {
    global $pdo;
    
    try {
        // Kullanıcı adı kontrolü
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Bu kullanıcı adı zaten kullanılıyor'];
        }
        
        // Email kontrolü
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Bu email adresi zaten kullanılıyor'];
        }
        
        // Kullanıcı ekleme
        $hashedPassword = hashPassword($password);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hashedPassword, $email, $role]);
        
        return ['success' => true, 'message' => 'Kullanıcı başarıyla oluşturuldu'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Veritabanı hatası'];
    }
}

/**
 * Şifre değiştirme
 */
function changePassword($userId, $oldPassword, $newPassword) {
    global $pdo;
    
    try {
        // Mevcut şifre kontrolü
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Mevcut şifre yanlış'];
        }
        
        // Yeni şifre güncelleme
        $hashedPassword = hashPassword($newPassword);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        return ['success' => true, 'message' => 'Şifre başarıyla değiştirildi'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Veritabanı hatası'];
    }
}

/**
 * Kullanıcı bilgilerini getirme
 */
function getCurrentUser() {
    if (!checkSession()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Admin yetkisi kontrolü
 */
function requireAdminAuth() {
    if (!checkSession() || $_SESSION['role'] !== 'admin') {
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => 'Yetkisiz erişim'], 401);
        } else {
            header('Location: index.php?error=unauthorized');
            exit();
        }
    }
}
?>