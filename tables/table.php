<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Masa numarası kontrolü
$tableNumber = $_GET['table'] ?? '';
if (empty($tableNumber)) {
    header('Location: ../index.php');
    exit();
}

// Masa bilgilerini getir
try {
    $stmt = $pdo->prepare("SELECT * FROM tables WHERE table_number = ? AND is_active = 1");
    $stmt->execute([$tableNumber]);
    $table = $stmt->fetch();
    
    if (!$table) {
        header('Location: ../index.php?error=table_not_found');
        exit();
    }
} catch (PDOException $e) {
    header('Location: ../index.php?error=database');
    exit();
}

// Kategorileri ve ürünleri getir
try {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id AND p.is_available = 1
        WHERE c.is_active = 1 
        GROUP BY c.id 
        HAVING product_count > 0
        ORDER BY c.sort_order, c.name
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.is_available = 1 AND c.is_active = 1 
        ORDER BY c.sort_order, p.sort_order, p.name
    ");
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // Ürünleri kategorilere göre grupla
    $productsByCategory = [];
    foreach ($products as $product) {
        $productsByCategory[$product['category_id']][] = $product;
    }
    
} catch (PDOException $e) {
    $categories = [];
    $products = [];
    $productsByCategory = [];
}

$restaurantName = getSetting('restaurant_name', 'Lezzet Restaurant');
$currency = getSetting('currency', 'TL');
$themeColor = getSetting('theme_color', '#e74c3c');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($table['table_name']); ?> - <?php echo escape($restaurantName); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/menu.css" rel="stylesheet">
    <style>
        :root {
            --theme-color: <?php echo escape($themeColor); ?>;
        }
    </style>
</head>
<body>
    <!-- Sticky Header -->
    <header class="sticky-top bg-white shadow-sm border-bottom">
        <div class="container-fluid px-3">
            <div class="row align-items-center py-2">
                <div class="col">
                    <h5 class="mb-0 fw-bold text-primary">
                        <i class="fas fa-utensils me-2"></i>
                        <?php echo escape($restaurantName); ?>
                    </h5>
                    <small class="text-muted">
                        <i class="fas fa-table me-1"></i>
                        <?php echo escape($table['table_name']); ?>
                    </small>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cartCount">
                            0
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Kategori Navigasyonu -->
    <nav class="bg-light border-bottom">
        <div class="container-fluid px-3">
            <div class="d-flex overflow-auto py-2" style="white-space: nowrap;">
                <?php foreach ($categories as $category): ?>
                <a href="#category-<?php echo $category['id']; ?>" 
                   class="btn btn-outline-secondary btn-sm me-2 flex-shrink-0 category-nav">
                    <?php echo escape($category['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>

    <!-- Ana İçerik -->
    <main class="container-fluid px-3 py-4">
        <?php if (empty($categories)): ?>
        <div class="text-center py-5">
            <i class="fas fa-utensils fa-3x text-muted mb-3"></i>
            <h4>Menü Şu Anda Mevcut Değil</h4>
            <p class="text-muted">Lütfen daha sonra tekrar deneyin.</p>
        </div>
        <?php else: ?>
            <?php foreach ($categories as $category): ?>
                <?php if (isset($productsByCategory[$category['id']])): ?>
                <section id="category-<?php echo $category['id']; ?>" class="mb-5">
                    <div class="row">
                        <div class="col-12">
                            <h3 class="section-title fw-bold text-primary mb-4">
                                <?php echo escape($category['name']); ?>
                            </h3>
                            <?php if ($category['description']): ?>
                            <p class="text-muted mb-4"><?php echo escape($category['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row g-3">
                        <?php foreach ($productsByCategory[$category['id']] as $product): ?>
                        <div class="col-12">
                            <div class="card product-card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="row">
                                        <?php if ($product['image']): ?>
                                        <div class="col-4 col-md-3">
                                            <img src="../uploads/<?php echo escape($product['image']); ?>" 
                                                 class="img-fluid rounded product-image" 
                                                 alt="<?php echo escape($product['name']); ?>">
                                        </div>
                                        <div class="col-8 col-md-9">
                                        <?php else: ?>
                                        <div class="col-12">
                                        <?php endif; ?>
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="card-title fw-bold mb-1">
                                                    <?php echo escape($product['name']); ?>
                                                </h5>
                                                <span class="badge bg-primary fs-6 ms-2">
                                                    <?php echo formatPrice($product['price']); ?>
                                                </span>
                                            </div>
                                            
                                            <?php if ($product['description']): ?>
                                            <p class="card-text text-muted small mb-3">
                                                <?php echo escape($product['description']); ?>
                                            </p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex align-items-center">
                                                <button class="btn btn-sm btn-outline-secondary me-2" 
                                                        onclick="changeQuantity(<?php echo $product['id']; ?>, -1)">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <span class="quantity-display fw-bold mx-2" 
                                                      id="qty-<?php echo $product['id']; ?>">0</span>
                                                <button class="btn btn-sm btn-outline-secondary me-3" 
                                                        onclick="changeQuantity(<?php echo $product['id']; ?>, 1)">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                                <button class="btn btn-primary btn-sm flex-grow-1" 
                                                        onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo escape($product['name']); ?>', <?php echo $product['price']; ?>)">
                                                    <i class="fas fa-cart-plus me-1"></i>
                                                    Sepete Ekle
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <!-- Sepet Offcanvas -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title">
                <i class="fas fa-shopping-cart me-2"></i>
                Sepetim
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div id="cartItems">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-shopping-cart fa-2x mb-3"></i>
                    <p>Sepetiniz boş</p>
                </div>
            </div>
            <div id="cartSummary" class="d-none">
                <hr>
                <div class="d-flex justify-content-between fw-bold">
                    <span>Toplam:</span>
                    <span id="cartTotal">0,00 <?php echo escape($currency); ?></span>
                </div>
                <button class="btn btn-success w-100 mt-3" onclick="proceedToOrder()">
                    <i class="fas fa-check me-2"></i>
                    Siparişi Tamamla
                </button>
            </div>
        </div>
    </div>

    <!-- Sipariş Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-clipboard-list me-2"></i>
                        Sipariş Özeti
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="orderForm">
                        <div class="mb-3">
                            <label for="customerName" class="form-label">Adınız (Opsiyonel)</label>
                            <input type="text" class="form-control" id="customerName" name="customerName">
                        </div>
                        <div class="mb-3">
                            <label for="orderNotes" class="form-label">Sipariş Notları (Opsiyonel)</label>
                            <textarea class="form-control" id="orderNotes" name="orderNotes" rows="3"></textarea>
                        </div>
                        <div id="orderSummary">
                            <!-- Sipariş özeti buraya gelecek -->
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="button" class="btn btn-success" onclick="submitOrder()">
                        <i class="fas fa-paper-plane me-2"></i>
                        Siparişi Gönder
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let cart = [];
        let tableId = <?php echo $table['id']; ?>;
        let tableNumber = '<?php echo escape($table['table_number']); ?>';

        // Miktar değiştirme
        function changeQuantity(productId, change) {
            const qtyElement = document.getElementById('qty-' + productId);
            let currentQty = parseInt(qtyElement.textContent);
            let newQty = Math.max(0, currentQty + change);
            qtyElement.textContent = newQty;
        }

        // Sepete ekleme
        function addToCart(productId, productName, price) {
            const qtyElement = document.getElementById('qty-' + productId);
            const quantity = parseInt(qtyElement.textContent);
            
            if (quantity === 0) {
                showToast('Lütfen önce miktar seçin', 'warning');
                return;
            }

            // Sepette var mı kontrol et
            const existingItem = cart.find(item => item.productId === productId);
            
            if (existingItem) {
                existingItem.quantity += quantity;
            } else {
                cart.push({
                    productId: productId,
                    productName: productName,
                    price: price,
                    quantity: quantity
                });
            }

            // Miktarı sıfırla
            qtyElement.textContent = '0';
            
            updateCartDisplay();
            showToast(productName + ' sepete eklendi', 'success');
        }

        // Sepet görüntüsünü güncelle
        function updateCartDisplay() {
            const cartCount = document.getElementById('cartCount');
            const cartItems = document.getElementById('cartItems');
            const cartSummary = document.getElementById('cartSummary');
            
            let totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            let totalPrice = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            cartCount.textContent = totalItems;
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-shopping-cart fa-2x mb-3"></i>
                        <p>Sepetiniz boş</p>
                    </div>
                `;
                cartSummary.classList.add('d-none');
            } else {
                let cartHTML = '';
                cart.forEach((item, index) => {
                    cartHTML += `
                        <div class="cart-item border-bottom pb-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">${item.productName}</h6>
                                    <small class="text-muted">${formatPrice(item.price)} x ${item.quantity}</small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">${formatPrice(item.price * item.quantity)}</div>
                                    <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                cartItems.innerHTML = cartHTML;
                document.getElementById('cartTotal').textContent = formatPrice(totalPrice);
                cartSummary.classList.remove('d-none');
            }
        }

        // Sepetten çıkarma
        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
            showToast('Ürün sepetten çıkarıldı', 'info');
        }

        // Sipariş işlemi
        function proceedToOrder() {
            if (cart.length === 0) {
                showToast('Sepetiniz boş', 'warning');
                return;
            }

            // Sipariş özetini oluştur
            let orderHTML = '<div class="table-responsive"><table class="table table-sm">';
            orderHTML += '<thead><tr><th>Ürün</th><th>Adet</th><th>Fiyat</th><th>Toplam</th></tr></thead><tbody>';
            
            let total = 0;
            cart.forEach(item => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                orderHTML += `
                    <tr>
                        <td>${item.productName}</td>
                        <td>${item.quantity}</td>
                        <td>${formatPrice(item.price)}</td>
                        <td>${formatPrice(itemTotal)}</td>
                    </tr>
                `;
            });
            
            orderHTML += `</tbody><tfoot><tr class="fw-bold"><td colspan="3">Toplam</td><td>${formatPrice(total)}</td></tr></tfoot></table></div>`;
            
            document.getElementById('orderSummary').innerHTML = orderHTML;
            
            // Modal'ı aç
            const orderModal = new bootstrap.Modal(document.getElementById('orderModal'));
            orderModal.show();
        }

        // Sipariş gönderme
        function submitOrder() {
            if (cart.length === 0) {
                showToast('Sepetiniz boş', 'warning');
                return;
            }

            const customerName = document.getElementById('customerName').value;
            const orderNotes = document.getElementById('orderNotes').value;
            const totalAmount = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

            const orderData = {
                table_id: tableId,
                customer_name: customerName,
                notes: orderNotes,
                total_amount: totalAmount,
                items: cart
            };

            fetch('../api/create_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Siparişiniz başarıyla gönderildi!', 'success');
                    cart = [];
                    updateCartDisplay();
                    bootstrap.Modal.getInstance(document.getElementById('orderModal')).hide();
                    bootstrap.Offcanvas.getInstance(document.getElementById('cartOffcanvas')).hide();
                } else {
                    showToast('Sipariş gönderilemedi: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Bir hata oluştu', 'danger');
            });
        }

        // Fiyat formatı
        function formatPrice(price) {
            return price.toLocaleString('tr-TR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' <?php echo escape($currency); ?>';
        }

        // Toast bildirimi
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toastContainer') || createToastContainer();
            
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-white bg-${type} border-0`;
            toast.setAttribute('role', 'alert');
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            
            toastContainer.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
            
            toast.addEventListener('hidden.bs.toast', () => {
                toast.remove();
            });
        }

        function createToastContainer() {
            const container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1100';
            document.body.appendChild(container);
            return container;
        }

        // Kategori navigasyonu
        document.querySelectorAll('.category-nav').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            updateCartDisplay();
        });
    </script>
</body>
</html>