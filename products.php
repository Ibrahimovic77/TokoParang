<?php
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete']) && $_GET['delete'] > 0) {
    $product_id = (int)$_GET['delete'];
    
    // Get product image before deleting
    $get_product = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $get_product->bind_param("i", $product_id);
    $get_product->execute();
    $product_result = $get_product->get_result();
    
    if ($product_result->num_rows > 0) {
        $product_data = $product_result->fetch_assoc();
        
        // Delete product
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $stmt->close();
        
        // Delete image file if exists
        if (!empty($product_data['image']) && file_exists('../' . $product_data['image'])) {
            unlink('../' . $product_data['image']);
        }
        
        $get_product->close();
        header('Location: products.php?success=Produk berhasil dihapus');
        exit();
    }
    
    $get_product->close();
}

// Get all products
$query = "SELECT p.*, c.name as category_name FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.created_at DESC";
$result = $conn->query($query);

$page_title = 'Kelola Produk - Admin';
require_once '../includes/header.php';
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-sword"></i> Kelola Produk</h1>
            <div style="display: flex; gap: 10px;">
                <a href="dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="product-form.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Produk
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gambar</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($product = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td>
                                    <?php if (!empty($product['image']) && file_exists('../' . $product['image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color);">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: var(--light-color); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--text-light);">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <br>
                                    <small style="color: #666;"><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . '...'; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                                <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                                <td><?php echo $product['stock']; ?></td>
                                <td>
                                    <span class="order-status status-<?php echo $product['status']; ?>">
                                        <?php echo $product['status'] === 'active' ? 'Aktif' : 'Tidak Aktif'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 10px;">
                                        <a href="product-form.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="products.php?delete=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada produk</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
.admin-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: var(--shadow);
}

.admin-table th,
.admin-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}

.admin-table thead th {
    background-color: var(--secondary-color);
    color: white;
    font-weight: 600;
}

.admin-table tbody tr:hover {
    background-color: var(--light-color);
}

.table-responsive {
    overflow-x: auto;
    background: white;
    border-radius: 12px;
    box-shadow: var(--shadow);
}
</style>

<?php
$conn->close();
require_once '../includes/footer.php';
?>

