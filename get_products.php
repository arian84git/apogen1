<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$type = $_GET['type'] ?? 'all';

// Optimized: Only select needed columns instead of SELECT *
if ($type === 'all') {
    $stmt = $conn->prepare("SELECT id, title, description, price, image_url, type, created_at FROM products WHERE active = 1 ORDER BY id DESC");
} else {
    $stmt = $conn->prepare("SELECT id, title, description, price, image_url, type, created_at FROM products WHERE type = ? AND active = 1 ORDER BY id DESC");
    $stmt->bind_param("s", $type);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();

echo json_encode($products, JSON_UNESCAPED_UNICODE);
?>