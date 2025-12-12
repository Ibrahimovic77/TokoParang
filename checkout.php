<?php
require_once 'config/auth.php';
require_once 'includes/header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user info
$user_query = "SELECT phone, address FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Get cart items
$cart_query = "SELECT c.quantity, p.id as product_id, p.name, p.price, p.stock 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

if ($cart_result->num_rows === 0) {
    header('Location: cart.php');
    exit();
}

$total = 0;
$items = [];
while ($item = $cart_result->fetch_assoc()) {
    $subtotal = $item['price'] * $item['quantity'];
    $total += $subtotal;
    $items[] = $item;
}

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = $_POST['shipping_address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (!empty($shipping_address) && !empty($phone)) {
        // Generate order number
        $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        
        $total_price = $total + 25000; // Include shipping
        
        // Create order
        $order_query = "INSERT INTO orders (user_id, order_number, total_price, shipping_address, phone, notes) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $order_stmt = $conn->prepare($order_query);
        $order_stmt->bind_param("isddss", $user_id, $order_number, $total_price, $shipping_address, $phone, $notes);
        
        if ($order_stmt->execute()) {
            $order_id = $conn->insert_id;
            
            // Create order items
            $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $item_stmt = $conn->prepare($item_query);
            
            foreach ($items as $item) {
                $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $item_stmt->execute();
                
                // Update stock
                $update_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $update_stock->bind_param("ii", $item['quantity'], $item['product_id']);
                $update_stock->execute();
                $update_stock->close();
            }
            
            $item_stmt->close();
            
            // Clear cart
            $clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $clear_cart->bind_param("i", $user_id);
            $clear_cart->execute();
            $clear_cart->close();
            
            $order_stmt->close();
            
            header('Location: order-success.php?order=' . $order_number);
            exit();
        } else {
            $error = 'Gagal membuat pesanan. Silakan coba lagi.';
        }
    } else {
        $error = 'Silakan isi semua field yang diperlukan!';
    }
}
?>
<main class="main-content">
    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-check-circle"></i> Checkout</h1>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="checkout-container">
            <div class="checkout-form-section">
                <h2>Informasi Pengiriman</h2>
                <form method="POST" class="checkout-form">
                    <div class="form-group">
                        <label for="phone">No. Telepon *</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="shipping_address">Alamat Pengiriman *</label>
                        <textarea id="shipping_address" name="shipping_address" rows="4" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Catatan (Opsional)</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Catatan khusus untuk pesanan Anda..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-large">Buat Pesanan</button>
                </form>
            </div>

            <div class="checkout-summary">
                <h2>Ringkasan Pesanan</h2>
                <div class="order-items">
                    <?php foreach ($items as $item): ?>
                        <div class="order-item">
                            <div>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <p><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                            </div>
                            <strong>Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="order-summary">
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
                </div>
            </div>
        </div>
    </div>
</main>

<?php
$user_stmt->close();
$cart_stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>

