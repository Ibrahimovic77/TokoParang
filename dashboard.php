<?php
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();

// Get statistics
$stats = [];

// Total products
$result = $conn->query("SELECT COUNT(*) as total FROM products");
$stats['products'] = $result->fetch_assoc()['total'];

// Total orders
$result = $conn->query("SELECT COUNT(*) as total FROM orders");
$stats['orders'] = $result->fetch_assoc()['total'];

// Total users
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['users'] = $result->fetch_assoc()['total'];

// Total revenue
$result = $conn->query("SELECT SUM(total_price) as total FROM orders WHERE status != 'cancelled'");
$revenue = $result->fetch_assoc()['total'];
$stats['revenue'] = $revenue ? $revenue : 0;

// Recent orders
$recent_orders_query = "SELECT o.*, u.full_name, u.username FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY o.created_at DESC LIMIT 5";
$recent_orders = $conn->query($recent_orders_query);

$page_title = 'Dashboard Admin - Toko Parang';
require_once '../includes/header.php';
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h1>
            <a href="../index.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #3498db;">
                    <i class="fas fa-sword"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['products']; ?></h3>
                    <p>Total Produk</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background-color: #2ecc71;">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['orders']; ?></h3>
                    <p>Total Pesanan</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background-color: #9b59b6;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['users']; ?></h3>
                    <p>Total User</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background-color: #e74c3c;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>Rp <?php echo number_format($stats['revenue'], 0, ',', '.'); ?></h3>
                    <p>Total Pendapatan</p>
                </div>
            </div>
        </div>

        <div class="admin-sections">
            <div class="admin-section">
                <h2>Menu Admin</h2>
                <div class="admin-menu-grid">
                    <a href="products.php" class="admin-menu-card">
                        <i class="fas fa-sword"></i>
                        <h3>Kelola Produk</h3>
                        <p>CRUD produk parang</p>
                    </a>
                    <a href="orders.php" class="admin-menu-card">
                        <i class="fas fa-box"></i>
                        <h3>Kelola Pesanan</h3>
                        <p>Lihat dan kelola pesanan</p>
                    </a>
                    <a href="categories.php" class="admin-menu-card">
                        <i class="fas fa-tags"></i>
                        <h3>Kelola Kategori</h3>
                        <p>CRUD kategori produk</p>
                    </a>
                    <a href="users.php" class="admin-menu-card">
                        <i class="fas fa-users"></i>
                        <h3>Kelola User</h3>
                        <p>Lihat dan kelola user</p>
                    </a>
                </div>
            </div>

            <div class="admin-section">
                <h2>Pesanan Terbaru</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>User</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_orders->num_rows > 0): ?>
                                <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                        <td>Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="order-status status-<?php echo $order['status']; ?>">
                                                <?php
                                                $status_labels = [
                                                    'pending' => 'Menunggu',
                                                    'processing' => 'Diproses',
                                                    'shipped' => 'Dikirim',
                                                    'delivered' => 'Selesai',
                                                    'cancelled' => 'Dibatalkan'
                                                ];
                                                echo $status_labels[$order['status']] ?? $order['status'];
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline">Detail</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada pesanan</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: var(--shadow);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: var(--transition);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.stat-icon {
    width: 70px;
    height: 70px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
}

.stat-info h3 {
    font-size: 2rem;
    color: var(--secondary-color);
    margin-bottom: 5px;
}

.stat-info p {
    color: var(--text-light);
    font-size: 0.9rem;
}

.admin-sections {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.admin-section {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.admin-section h2 {
    margin-bottom: 20px;
    color: var(--secondary-color);
}

.admin-menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.admin-menu-card {
    background: var(--light-color);
    padding: 25px;
    border-radius: 12px;
    text-align: center;
    text-decoration: none;
    color: var(--text-color);
    transition: var(--transition);
    border: 2px solid transparent;
}

.admin-menu-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-5px);
    box-shadow: var(--shadow);
}

.admin-menu-card i {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 15px;
}

.admin-menu-card h3 {
    margin-bottom: 10px;
    color: var(--secondary-color);
}

.admin-menu-card p {
    color: var(--text-light);
    font-size: 0.9rem;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}

.admin-table thead th {
    background-color: var(--secondary-color);
    color: white;
    font-weight: 600;
}

.table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .admin-menu-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
$conn->close();
require_once '../includes/footer.php';
?>

