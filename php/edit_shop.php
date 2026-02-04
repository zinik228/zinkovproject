<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shop_id = intval($_POST['shop_id']);
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $working_hours = trim($_POST['working_hours']);
    $phone = trim($_POST['phone']);
    $description = trim($_POST['description']);
    $map_iframe = trim($_POST['map_iframe']);
    $is_main_warehouse = isset($_POST['is_main_warehouse']) ? 1 : 0;
    if (empty($name) || empty($address) || empty($working_hours) || empty($phone)) {
        $_SESSION['error'] = 'Заполните все обязательные поля';
        header('Location: ../admin_panel.php');
        exit;
    }
    if ($is_main_warehouse) {
        $conn->query("UPDATE shops SET is_main_warehouse = FALSE WHERE id != $shop_id");
    }
    $stmt = $conn->prepare("UPDATE shops SET name = ?, address = ?, working_hours = ?, phone = ?, description = ?, map_iframe = ?, is_main_warehouse = ? WHERE id = ?");
    $stmt->bind_param("ssssssii", $name, $address, $working_hours, $phone, $description, $map_iframe, $is_main_warehouse, $shop_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Магазин успешно обновлен';
    } else {
        $_SESSION['error'] = 'Ошибка при обновлении магазина: ' . $conn->error;
    }
    $stmt->close();
    header('Location: ../admin_panel.php');
    exit;
}
if (isset($_GET['id'])) {
    $shop_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM shops WHERE id = ?");
    $stmt->bind_param("i", $shop_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $shop = $result->fetch_assoc();
        echo json_encode($shop);
    } else {
        echo json_encode(['error' => 'Магазин не найден']);
    }
    $stmt->close();
    exit;
}
?>