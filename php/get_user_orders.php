<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['orders' => []]);
    exit();
}
$user_id = $_SESSION['user_id'];
$query = "
SELECT 
    o.id,
    o.fio,
    o.phone,
    o.email,
    o.shop_id,
    o.status,
    o.created_at,
    s.name as shop_name,
    s.address as shop_address
FROM orders o
LEFT JOIN shops s ON o.shop_id = s.id
WHERE o.user_id = ?
ORDER BY o.created_at DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = [];
while ($order = $result->fetch_assoc()) {
    $items_query = "
        SELECT p.name as product_name, oi.price, oi.quantity 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param("i", $order['id']);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    $items = [];
    while ($item = $items_result->fetch_assoc()) {
        $items[] = $item;
    }
    $order['items'] = $items;
    $orders[] = $order;
}
header('Content-Type: application/json');
echo json_encode(['orders' => $orders]);
$conn->close();
?>
