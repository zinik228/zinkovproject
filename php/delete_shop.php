<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['shop_id'])) {
    $shop_id = intval($_POST['shop_id']);
    $stmt = $conn->prepare("DELETE FROM shops WHERE id = ?");
    $stmt->bind_param("i", $shop_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Магазин успешно удален';
    } else {
        $_SESSION['error'] = 'Ошибка при удалении магазина: ' . $conn->error;
    }
    $stmt->close();
    header('Location: ../admin_panel.php');
    exit;
}
?>