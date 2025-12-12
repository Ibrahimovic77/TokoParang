<?php
require_once 'config/auth.php';
require_once 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: products.php');
    exit();
}

$product_id = (int)$_GET['id'];
$conn = getDBConnection();

$query = "SELECT p.*, c.name as category_name FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = ? AND p.status = 'active'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: products.php');
    exit();
}

$product = $result->fetch_assoc();
$page_title = $product['name'] . ' - Toko Parang';
?>
<main class="main-content">
    <div class="container">
        <div class="product-detail">
            <div class="product-detail-image">
                <?php if (!empty($product['image']) && file_exists($product['image'])): ?>
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         style="width: 100%; max-height: 500px; object-fit: contain; border-radius: 12px; background: var(--light-color); padding: 20px;">
                <?php else: ?>
                    <div class="product-placeholder large">
                        <i class="fas fa-sword"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="product-detail-info">
                <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="product-description-full"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <div class="product-specs-detail">
                    <h3>Spesifikasi</h3>
                    <div class="specs-grid">
                        <div class="spec-item">
                            <i class="fas fa-ruler"></i>
                            <div>
                                <strong>Panjang</strong>
                                <p><?php echo $product['length']; ?> cm</p>
                            </div>
                        </div>
                        <div class="spec-item">
                            <i class="fas fa-weight"></i>
                            <div>
                                <strong>Berat</strong>
                                <p><?php echo $product['weight']; ?> kg</p>
                            </div>
                        </div>
                        <div class="spec-item">
                            <i class="fas fa-tag"></i>
                            <div>
                                <strong>Material</strong>
                                <p><?php echo htmlspecialchars($product['material']); ?></p>
                            </div>
                        </div>
                        <div class="spec-item">
                            <i class="fas fa-box"></i>
                            <div>
                                <strong>Stok</strong>
                                <p><?php echo $product['stock']; ?> unit</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="product-price-section">
                    <div class="price-large">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                    <?php if ($product['stock'] > 0): ?>
                        <div class="stock-available">
                            <i class="fas fa-check-circle"></i> Tersedia
                        </div>
                    <?php else: ?>
                        <div class="stock-unavailable">
                            <i class="fas fa-times-circle"></i> Stok Habis
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-actions-detail">
                    <?php if ($product['stock'] > 0): ?>
                        <button class="btn btn-primary btn-large add-to-cart" data-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                        </button>
                    <?php else: ?>
                        <button class="btn btn-disabled btn-large" disabled>Stok Habis</button>
                    <?php endif; ?>
                    <a href="products.php" class="btn btn-outline btn-large">Kembali ke Produk</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>

