<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
$order_id = (int)($_GET['id'] ?? 0);
$new_status = $_GET['status'] ?? '';
if ($order_id <= 0 || empty($new_status)) {
    header("Location: ../admin_panel.php?tab=orders");
    exit();
}
if (in_array($new_status, ['pending', 'completed', 'cancelled'])) {
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    $stmt->execute();
}
header("Location: ../admin_panel.php?tab=orders");
$conn->close();
?>
