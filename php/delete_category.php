<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit();
}
include 'db.php';
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $check = $conn->query("SELECT COUNT(*) as count FROM products WHERE category = (SELECT name FROM categories WHERE id = $id)");
    $count = $check->fetch_assoc()['count'];
    if ($count > 0) {
        echo "Нельзя удалить категорию, в которой есть товары.";
        exit();
    }
    $conn->query("DELETE FROM categories WHERE id = $id");
    header("Location: ../admin_panel.php?tab=categories");
    exit();
}
?>