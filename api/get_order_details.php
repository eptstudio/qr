<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$orderId = intval($_GET['id'] ?? 0);

if ($orderId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Geçersiz sipariş ID']);
}

try {
    // Sipariş bilgilerini getir
    $stmt = $pdo->prepare("
        SELECT o.*, t.table_name, t.table_number
        FROM orders o
        JOIN tables t ON o.table_id = t.id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        jsonResponse(['success' => false, 'message' => 'Sipariş bulunamadı']);
    }

    // Sipariş öğelerini getir
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.description
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
        ORDER BY p.name
    ");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll();

    // HTML içeriği oluştur
    $html = '
    <div class="row mb-3">
        <div class="col-md-6">
            <h6><i class="fas fa-table me-2"></i>Masa Bilgisi</h6>
            <p>' . escape($order['table_name']) . ' (' . escape($order['table_number']) . ')</p>
        </div>
        <div class="col-md-6">
            <h6><i class="fas fa-user me-2"></i>Müşteri</h6>
            <p>' . escape($order['customer_name'] ?: 'Misafir') . '</p>
        </div>
    </div>
    
    <div class="row mb-3">
        <div class="col-md-6">
            <h6><i class="fas fa-clock me-2"></i>Sipariş Tarihi</h6>
            <p>' . formatDate($order['created_at']) . '</p>
        </div>
        <div class="col-md-6">
            <h6><i class="fas fa-info-circle me-2"></i>Durum</h6>
            <p><span class="badge ' . getStatusBadgeClass($order['status']) . '">' . getOrderStatus($order['status']) . '</span></p>
        </div>
    </div>';

    if ($order['notes']) {
        $html .= '
        <div class="mb-3">
            <h6><i class="fas fa-sticky-note me-2"></i>Sipariş Notları</h6>
            <p class="text-muted">' . escape($order['notes']) . '</p>
        </div>';
    }

    $html .= '
    <h6><i class="fas fa-list me-2"></i>Sipariş Öğeleri</h6>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Adet</th>
                    <th>Birim Fiyat</th>
                    <th>Toplam</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($items as $item) {
        $html .= '
            <tr>
                <td>
                    <strong>' . escape($item['product_name']) . '</strong>';
        if ($item['description']) {
            $html .= '<br><small class="text-muted">' . escape($item['description']) . '</small>';
        }
        if ($item['notes']) {
            $html .= '<br><small class="text-info"><i class="fas fa-comment"></i> ' . escape($item['notes']) . '</small>';
        }
        $html .= '
                </td>
                <td>' . $item['quantity'] . '</td>
                <td>' . formatPrice($item['unit_price']) . '</td>
                <td>' . formatPrice($item['total_price']) . '</td>
            </tr>';
    }

    $html .= '
            </tbody>
            <tfoot>
                <tr class="table-dark">
                    <th colspan="3">Toplam</th>
                    <th>' . formatPrice($order['total_amount']) . '</th>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="mt-3">
        <form method="POST" action="orders.php" class="d-inline">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="order_id" value="' . $order['id'] . '">';
    
    // Durum değiştirme butonları
    if ($order['status'] !== 'completed' && $order['status'] !== 'cancelled') {
        $statuses = [
            'new' => ['preparing', 'Hazırlığa Al', 'btn-warning'],
            'preparing' => ['ready', 'Hazır Olarak İşaretle', 'btn-info'],
            'ready' => ['completed', 'Tamamlandı Olarak İşaretle', 'btn-success']
        ];
        
        if (isset($statuses[$order['status']])) {
            list($nextStatus, $buttonText, $buttonClass) = $statuses[$order['status']];
            $html .= '
            <input type="hidden" name="status" value="' . $nextStatus . '">
            <button type="submit" class="btn ' . $buttonClass . ' me-2">
                <i class="fas fa-check me-1"></i>' . $buttonText . '
            </button>';
        }
        
        // İptal butonu
        if ($order['status'] === 'new') {
            $html .= '
            <button type="button" class="btn btn-danger" onclick="cancelOrder(' . $order['id'] . ')">
                <i class="fas fa-times me-1"></i>İptal Et
            </button>';
        }
    }

    $html .= '
        </form>
    </div>';

    jsonResponse([
        'success' => true,
        'html' => $html,
        'order' => $order
    ]);

} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Veritabanı hatası'], 500);
}
?>