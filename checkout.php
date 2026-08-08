<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;

if (!$user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'کاربر نامشخص'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Optimized: Use transaction for atomic operations
$conn->begin_transaction();

try {
    // دریافت آیتم‌های سبد
    $stmt = $conn->prepare("SELECT c.product_id, c.quantity, p.price, p.active FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cartItems = [];
    $total = 0;
    while ($row = $result->fetch_assoc()) {
        // Only include active products
        if ($row['active']) {
            $cartItems[] = $row;
            $total += $row['price'] * $row['quantity'];
        }
    }
    $stmt->close();

    if (empty($cartItems)) {
        $conn->rollback();
        http_response_code(400);
        echo json_encode(['error' => 'سبد خرید خالی است'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ایجاد سفارش جدید
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
    $stmt->bind_param("ii", $user_id, $total);
    $stmt->execute();
    $order_id = $conn->insert_id;
    $stmt->close();

    // Optimized: Batch insert for order items using multi-query
    $itemsQuery = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ";
    $values = [];
    foreach ($cartItems as $item) {
        $values[] = "(" . intval($order_id) . ", " . intval($item['product_id']) . ", " . intval($item['quantity']) . ", " . floatval($item['price']) . ")";
    }
    $itemsQuery .= implode(', ', $values);
    $conn->query($itemsQuery);

    // پاک کردن سبد خرید
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
    
    echo json_encode(['success' => true, 'order_id' => $order_id, 'total' => $total], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'خطا در پردازش سفارش'], JSON_UNESCAPED_UNICODE);
}
?>