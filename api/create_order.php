<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Sadece POST istekleri kabul edilir'], 405);
}

try {
    // JSON veriyi oku
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz JSON verisi']);
    }

    // Gerekli alanları kontrol et
    $requiredFields = ['table_id', 'total_amount', 'items'];
    foreach ($requiredFields as $field) {
        if (!isset($input[$field])) {
            jsonResponse(['success' => false, 'message' => "Eksik alan: $field"]);
        }
    }

    $tableId = intval($input['table_id']);
    $customerName = trim($input['customer_name'] ?? '');
    $notes = trim($input['notes'] ?? '');
    $totalAmount = floatval($input['total_amount']);
    $items = $input['items'];

    // Validation
    if ($tableId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz masa ID']);
    }

    if ($totalAmount <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz toplam tutar']);
    }

    if (empty($items) || !is_array($items)) {
        jsonResponse(['success' => false, 'message' => 'Sipariş öğeleri boş']);
    }

    // Masa kontrolü
    $stmt = $pdo->prepare("SELECT id FROM tables WHERE id = ? AND is_active = 1");
    $stmt->execute([$tableId]);
    if (!$stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz masa']);
    }

    // Transaction başlat
    $pdo->beginTransaction();

    try {
        // Sipariş oluştur
        $stmt = $pdo->prepare("
            INSERT INTO orders (table_id, customer_name, total_amount, notes, status, created_at) 
            VALUES (?, ?, ?, ?, 'new', NOW())
        ");
        $stmt->execute([$tableId, $customerName, $totalAmount, $notes]);
        $orderId = $pdo->lastInsertId();

        // Sipariş öğelerini ekle
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) 
            VALUES (?, ?, ?, ?, ?)
        ");

        $calculatedTotal = 0;
        foreach ($items as $item) {
            $productId = intval($item['productId']);
            $quantity = intval($item['quantity']);
            $unitPrice = floatval($item['price']);
            $itemTotal = $unitPrice * $quantity;
            
            if ($productId <= 0 || $quantity <= 0 || $unitPrice <= 0) {
                throw new Exception('Geçersiz ürün bilgisi');
            }

            // Ürün kontrolü ve fiyat doğrulama
            $productStmt = $pdo->prepare("SELECT price, is_available FROM products WHERE id = ?");
            $productStmt->execute([$productId]);
            $product = $productStmt->fetch();
            
            if (!$product || !$product['is_available']) {
                throw new Exception('Ürün mevcut değil: ' . $productId);
            }

            // Fiyat kontrolü (küçük tolerans ile)
            if (abs($product['price'] - $unitPrice) > 0.01) {
                throw new Exception('Ürün fiyatı değişmiş, lütfen sayfayı yenileyin');
            }

            $stmt->execute([$orderId, $productId, $quantity, $unitPrice, $itemTotal]);
            $calculatedTotal += $itemTotal;
        }

        // Toplam tutar kontrolü
        if (abs($calculatedTotal - $totalAmount) > 0.01) {
            throw new Exception('Toplam tutar uyuşmuyor');
        }

        $pdo->commit();

        // Başarılı response
        jsonResponse([
            'success' => true, 
            'message' => 'Sipariş başarıyla oluşturuldu',
            'order_id' => $orderId
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => $e->getMessage()]);
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Veritabanı hatası']);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()]);
}
?>