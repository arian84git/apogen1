<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    http_response_code(400);
    echo json_encode(['error' => 'slug required']);
    exit;
}

// Optimized: Only select needed columns instead of SELECT *
if (is_numeric($slug)) {
    $stmt = $conn->prepare("SELECT id, title, description, price, image_url, type, featured, view_count, created_at FROM products WHERE id = ? AND active = 1");
    $stmt->bind_param("i", $slug);
} else {
    $stmt = $conn->prepare("SELECT id, title, description, price, image_url, type, featured, view_count, created_at FROM products WHERE slug = ? AND active = 1");
    $stmt->bind_param("s", $slug);
}

$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if ($product) {
    // Optimized: Use prepared statement for UPDATE to prevent SQL injection
    $updateStmt = $conn->prepare("UPDATE products SET view_count = view_count + 1 WHERE id = ?");
    $updateStmt->bind_param("i", $product['id']);
    $updateStmt->execute();
    $updateStmt->close();
    
    echo json_encode($product, JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'محصول یافت نشد'], JSON_UNESCAPED_UNICODE);
}
?>