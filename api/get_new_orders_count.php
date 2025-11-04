<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Yeni siparişlerin sayısını al
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM orders 
        WHERE status = 'new' AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    
    // Son kontrol zamanını session'da tut
    $lastCheck = $_SESSION['last_order_check'] ?? 0;
    $currentTime = time();
    
    // Son 30 saniyede yeni sipariş var mı?
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as new_count 
        FROM orders 
        WHERE status = 'new' AND created_at > FROM_UNIXTIME(?)
    ");
    $stmt->execute([$lastCheck]);
    $newResult = $stmt->fetch();
    
    $_SESSION['last_order_check'] = $currentTime;

    jsonResponse([
        'success' => true,
        'count' => intval($result['count']),
        'hasNew' => intval($newResult['new_count']) > 0
    ]);

} catch (PDOException $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Veritabanı hatası'
    ], 500);
}
?>