<?php
require_once 'config/auth.php';
require_once 'includes/header.php';

$order_number = $_GET['order'] ?? '';
?>
<main class="main-content">
    <div class="container">
        <div class="success-message">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Pesanan Berhasil!</h1>
            <p>Terima kasih atas pesanan Anda.</p>
            <?php if ($order_number): ?>
                <p class="order-number">Nomor Pesanan: <strong><?php echo htmlspecialchars($order_number); ?></strong></p>
            <?php endif; ?>
            <div class="success-actions">
                <a href="orders.php" class="btn btn-primary">Lihat Pesanan Saya</a>
                <a href="products.php" class="btn btn-outline">Lanjut Belanja</a>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>

