<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $conn->query("UPDATE shops SET is_main_warehouse = FALSE");
    }
    $stmt = $conn->prepare("INSERT INTO shops (name, address, working_hours, phone, description, map_iframe, is_main_warehouse) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssi", $name, $address, $working_hours, $phone, $description, $map_iframe, $is_main_warehouse);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Магазин успешно добавлен';
    } else {
        $_SESSION['error'] = 'Ошибка при добавлении магазина: ' . $conn->error;
    }
    $stmt->close();
    header('Location: ../admin_panel.php');
    exit;
}
?>