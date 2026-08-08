<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if (!$user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'user_id required'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Optimized: Only select needed columns and filter active products
$sql = "SELECT c.id as cart_id, c.product_id, c.quantity, p.title, p.price, p.type, p.image_url, p.active
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ? AND p.active = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart = [];
while ($row = $result->fetch_assoc()) {
    $cart[] = $row;
}
$stmt->close();

echo json_encode($cart, JSON_UNESCAPED_UNICODE);
?>
