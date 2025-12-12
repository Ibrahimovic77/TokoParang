<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
$quantity = isset($data['quantity']) ? (int)$data['quantity'] : 1;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Product ID tidak valid']);
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Check if product exists and has stock
$product_query = "SELECT id, stock FROM products WHERE id = ? AND status = 'active'";
$product_stmt = $conn->prepare($product_query);
$product_stmt->bind_param("i", $product_id);
$product_stmt->execute();
$product_result = $product_stmt->get_result();

if ($product_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
    $product_stmt->close();
    $conn->close();
    exit();
}

$product = $product_result->fetch_assoc();

if ($product['stock'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi']);
    $product_stmt->close();
    $conn->close();
    exit();
}

// Check if item already in cart
$check_query = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("ii", $user_id, $product_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    // Update quantity
    $cart_item = $check_result->fetch_assoc();
    $new_quantity = $cart_item['quantity'] + $quantity;
    
    if ($new_quantity > $product['stock']) {
        echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi']);
        $check_stmt->close();
        $product_stmt->close();
        $conn->close();
        exit();
    }
    
    $update_query = "UPDATE cart SET quantity = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
    
    if ($update_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan produk']);
    }
    
    $update_stmt->close();
} else {
    // Insert new cart item
    $insert_query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
    
    if ($insert_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan produk']);
    }
    
    $insert_stmt->close();
}

$check_stmt->close();
$product_stmt->close();
$conn->close();
?>

