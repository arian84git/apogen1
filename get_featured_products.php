<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// Optimized: Only select needed columns instead of SELECT *
$stmt = $conn->prepare("SELECT id, title, description, price, image_url, featured, created_at FROM products WHERE active = 1 AND featured = 1 ORDER BY id DESC LIMIT 6");
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();

echo json_encode($products, JSON_UNESCAPED_UNICODE);
?>