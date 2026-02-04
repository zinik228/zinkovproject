<?php
require_once 'db.php';
header('Content-Type: application/json');
$product_id = intval($_GET['product_id'] ?? 0);
if ($product_id < 1) {
    echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
    exit;
}
$stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode(['success' => true, 'quantity' => (int)$row['quantity']]);
} else {
    echo json_encode(['success' => false, 'error' => 'Product not found']);
}
?>
