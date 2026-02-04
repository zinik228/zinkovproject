<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
include 'db.php';
if (isset($_GET['id']) && isset($_GET['role'])) {
    $id = (int)$_GET['id'];
    $role = $_GET['role'];
    if ($role == 'admin' || $role == 'user') {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $role, $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Роль пользователя успешно изменена!';
        } else {
            $_SESSION['error'] = 'Ошибка при изменении роли пользователя!';
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Недопустимая роль!';
    }
    header("Location: ../admin_panel.php?tab=users");
    exit();
} else {
    $_SESSION['error'] = 'Недостаточно параметров!';
    header("Location: ../admin_panel.php?tab=users");
    exit();
}
?>