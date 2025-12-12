<?php
require_once 'config/auth.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get featured products
$featured_query = "SELECT p.*, c.name as category_name FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.id 
                   WHERE p.status = 'active' 
                   ORDER BY p.created_at DESC LIMIT 6";
$featured_result = $conn->query($featured_query);

// Get categories
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);
?>
<main class="main-content">
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Selamat Datang di Toko Parang</h1>
                <p>Koleksi parang berkualitas tinggi untuk berbagai kebutuhan Anda</p>
                <a href="products.php" class="btn btn-primary btn-large">Lihat Produk</a>
            </div>
        </div>
    </section>

    <section class="categories-section">
        <div class="container">
            <h2 class="section-title">Kategori Produk</h2>
            <div class="categories-grid">
                <?php while ($category = $categories_result->fetch_assoc()): ?>
                    <div class="category-card">
                        <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                        <p><?php echo htmlspecialchars($category['description']); ?></p>
                        <a href="products.php?category=<?php echo $category['id']; ?>" class="btn btn-outline">Lihat Produk</a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <section class="products-section">
        <div class="container">
            <h2 class="section-title">Produk Terbaru</h2>
            <div class="products-grid">
                <?php while ($product = $featured_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <span class="product-badge"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <?php if (!empty($product['image']) && file_exists($product['image'])): ?>
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0;">
                            <?php else: ?>
                                <div class="product-placeholder">
                                    <i class="fas fa-sword"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 80)) . '...'; ?></p>
                            <div class="product-specs">
                                <span><i class="fas fa-ruler"></i> <?php echo $product['length']; ?> cm</span>
                                <span><i class="fas fa-weight"></i> <?php echo $product['weight']; ?> kg</span>
                            </div>
                            <div class="product-footer">
                                <span class="product-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></span>
                                <span class="product-stock">Stok: <?php echo $product['stock']; ?></span>
                            </div>
                            <div class="product-actions">
                                <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-outline">Detail</a>
                                <?php if ($product['stock'] > 0): ?>
                                    <button class="btn btn-primary add-to-cart" data-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus"></i> Tambah
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-disabled" disabled>Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center" style="margin-top: 2rem;">
                <a href="products.php" class="btn btn-primary">Lihat Semua Produk</a>
            </div>
        </div>
    </section>
</main>

<?php
$conn->close();
require_once 'includes/footer.php';
?>

