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
    $stmt = $conn->prepare("SELECT id, slug, title, summary, content, image, created_at, product_ids FROM news WHERE id = ?");
    $stmt->bind_param("i", $slug);
} else {
    $stmt = $conn->prepare("SELECT id, slug, title, summary, content, image, created_at, product_ids FROM news WHERE slug = ?");
    $stmt->bind_param("s", $slug);
}

$stmt->execute();
$result = $stmt->get_result();
$news = $result->fetch_assoc();
$stmt->close();

if (!$news) {
    http_response_code(404);
    echo json_encode(['error' => 'خبر یافت نشد'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Optimized: Use prepared statement for UPDATE to prevent SQL injection
$updateStmt = $conn->prepare("UPDATE news SET view_count = view_count + 1 WHERE id = ?");
$updateStmt->bind_param("i", $news['id']);
$updateStmt->execute();
$updateStmt->close();

// دریافت محصولات مرتبط با خبر
$related_products = [];
if (!empty($news['product_ids'])) {
    $ids = explode(',', $news['product_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    // Optimized: Only select needed columns
    $stmt = $conn->prepare("SELECT id, title, slug, image, price FROM products WHERE id IN ($placeholders) AND active = 1");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $related_products[] = $row;
    }
    $stmt->close();
}
$news['related_products'] = $related_products;

echo json_encode($news, JSON_UNESCAPED_UNICODE);
?>