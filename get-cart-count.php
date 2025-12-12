<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

$query = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

$count = $data['total'] ?? 0;

echo json_encode(['count' => (int)$count]);

$stmt->close();
$conn->close();
?>

