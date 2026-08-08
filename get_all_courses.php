<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

// Input validation and sanitization
$page = max(1, isset($_GET['page']) ? intval($_GET['page']) : 1);
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build secure query with prepared statements
$where = "active = 1 AND type = 'course'";
$params = [];
$types = "";

if (!empty($search)) {
    $searchTerm = "%$search%";
    $where .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

// Optimized: Only select needed columns instead of SELECT *
$sql = "SELECT id, title, description, price, image_url, type, created_at 
        FROM products 
        WHERE $where 
        ORDER BY id DESC 
        LIMIT ?, ?";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types . "ii", ...array_merge($params, [$offset, $per_page]));
} else {
    $stmt->bind_param("ii", $offset, $per_page);
}
$stmt->execute();
$result = $stmt->get_result();

$courses = [];
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}
$stmt->close();

// Optimized: Reuse the same WHERE clause for count
$countSql = "SELECT COUNT(*) as c FROM products WHERE $where";
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['c'];
$countStmt->close();

echo json_encode([
    'courses' => $courses,
    'total' => $total,
    'total_pages' => ceil($total / $per_page),
    'current_page' => $page
], JSON_UNESCAPED_UNICODE);
?>