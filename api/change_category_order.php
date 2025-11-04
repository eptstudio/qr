<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

requireAdminAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Sadece POST istekleri kabul edilir'], 405);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz JSON verisi']);
    }

    $categoryId = intval($input['category_id'] ?? 0);
    $direction = $input['direction'] ?? '';

    if ($categoryId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz kategori ID']);
    }

    if (!in_array($direction, ['up', 'down'])) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz yön']);
    }

    // Mevcut kategoriyi getir
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();

    if (!$category) {
        jsonResponse(['success' => false, 'message' => 'Kategori bulunamadı']);
    }

    $currentOrder = $category['sort_order'];

    if ($direction === 'up') {
        // Bir üstteki kategoriyi bul
        $stmt = $pdo->prepare("
            SELECT * FROM categories 
            WHERE sort_order < ? 
            ORDER BY sort_order DESC 
            LIMIT 1
        ");
        $stmt->execute([$currentOrder]);
        $swapCategory = $stmt->fetch();
        
        if ($swapCategory) {
            $newOrder = $swapCategory['sort_order'];
            $swapOrder = $currentOrder;
        } else {
            jsonResponse(['success' => false, 'message' => 'Kategori zaten en üstte']);
        }
    } else {
        // Bir alttaki kategoriyi bul
        $stmt = $pdo->prepare("
            SELECT * FROM categories 
            WHERE sort_order > ? 
            ORDER BY sort_order ASC 
            LIMIT 1
        ");
        $stmt->execute([$currentOrder]);
        $swapCategory = $stmt->fetch();
        
        if ($swapCategory) {
            $newOrder = $swapCategory['sort_order'];
            $swapOrder = $currentOrder;
        } else {
            jsonResponse(['success' => false, 'message' => 'Kategori zaten en altta']);
        }
    }

    // Transaction başlat
    $pdo->beginTransaction();

    try {
        // Kategorilerin sıralarını değiştir
        $stmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
        $stmt->execute([$newOrder, $categoryId]);
        
        $stmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
        $stmt->execute([$swapOrder, $swapCategory['id']]);

        $pdo->commit();

        jsonResponse(['success' => true, 'message' => 'Sıralama güncellendi']);

    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Sıralama güncellenemedi']);
    }

} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Veritabanı hatası'], 500);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
?>