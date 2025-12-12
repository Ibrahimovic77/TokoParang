<?php
require_once '../config/database.php';
requireAdmin();

if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit();
}

$order_id = (int)$_GET['id'];
$conn = getDBConnection();

// Get order
$order_query = "SELECT o.*, u.full_name, u.username, u.email FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header('Location: orders.php');
    exit();
}

$order = $order_result->fetch_assoc();

// Get order items
$items_query = "SELECT oi.*, p.name as product_name FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$page_title = 'Detail Pesanan - Admin';
require_once '../includes/header.php';
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1>Detail Pesanan #<?php echo htmlspecialchars($order['order_number']); ?></h1>
            <a href="orders.php" class="btn btn-outline">Kembali</a>
        </div>

        <div class="order-detail-container">
            <div class="order-info-card">
                <h2>Informasi Pesanan</h2>
                <div class="info-grid">
                    <div>
                        <strong>Status:</strong>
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
                    </div>
                    <div>
                        <strong>Pelanggan:</strong>
                        <p><?php echo htmlspecialchars($order['full_name']); ?></p>
                        <p style="font-size: 0.9rem; color: #666;"><?php echo htmlspecialchars($order['email']); ?></p>
                    </div>
                    <div>
                        <strong>Tanggal:</strong>
                        <p><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div>
                        <strong>Alamat Pengiriman:</strong>
                        <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    </div>
                    <div>
                        <strong>Telepon:</strong>
                        <p><?php echo htmlspecialchars($order['phone']); ?></p>
                    </div>
                    <?php if ($order['notes']): ?>
                        <div>
                            <strong>Catatan:</strong>
                            <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="order-items-card">
                <h2>Item Pesanan</h2>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $items_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><strong>Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></strong></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3"><strong>Total:</strong></td>
                            <td><strong>Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</main>

<?php
$order_stmt->close();
$items_stmt->close();
$conn->close();
require_once '../includes/footer.php';
?>

