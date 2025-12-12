<?php
require_once 'config/auth.php';
require_once 'includes/header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle remove from cart
if (isset($_GET['remove']) && $_GET['remove'] > 0) {
    $cart_id = (int)$_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header('Location: cart.php');
    exit();
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $cart_id = (int)$_POST['cart_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity > 0) {
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: cart.php');
    exit();
}

// Get cart items
$query = "SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.stock, p.image 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = ? 
          ORDER BY c.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h1>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <div class="cart-container">
                <div class="cart-items">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $result->fetch_assoc()): 
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                            ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <div class="product-placeholder small">
                                                <i class="fas fa-sword"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                                <?php if ($item['stock'] < $item['quantity']): ?>
                                                    <p class="text-warning">Stok tersedia: <?php echo $item['stock']; ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                    <td>
                                        <form method="POST" class="quantity-form">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock']; ?>" class="quantity-input">
                                            <button type="submit" name="update_cart" class="btn btn-sm btn-outline">Update</button>
                                        </form>
                                    </td>
                                    <td><strong>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Hapus item ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-summary">
                    <h3>Ringkasan Belanja</h3>
                    <div class="summary-item">
                        <span>Subtotal:</span>
                        <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Ongkir:</span>
                        <span>Rp 25.000</span>
                    </div>
                    <div class="summary-total">
                        <span>Total:</span>
                        <span>Rp <?php echo number_format($total + 25000, 0, ',', '.'); ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-primary btn-block btn-large">Checkout</a>
                    <a href="products.php" class="btn btn-outline btn-block">Lanjut Belanja</a>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart"></i>
                <h3>Keranjang Anda Kosong</h3>
                <p>Mulai berbelanja untuk menambahkan produk ke keranjang</p>
                <a href="products.php" class="btn btn-primary">Lihat Produk</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>

