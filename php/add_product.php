<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $category = $conn->real_escape_string($_POST['category']);
    $price = (float)$_POST['price'];
    $discount = (float)$_POST['discount'];
    $description = $conn->real_escape_string($_POST['description']);
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg');
    $images = [];
    $image = '';
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $upload_dir = '../img/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if ($_FILES['images']['error'][$i] == 0) {
                $file_type = $_FILES['images']['type'][$i];
                $file_size = $_FILES['images']['size'][$i];
                if (!in_array($file_type, $allowed_types)) {
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Недопустимый тип файла (файл $i). Разрешены только JPEG, PNG, GIF, WebP."));
                    exit;
                }
                if ($file_size > 5 * 1024 * 1024) {
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Файл слишком большой (файл $i). Максимум 5MB."));
                    exit;
                }
                $file_name = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                $target_file = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_file)) {
                    $images[] = 'img/' . $file_name;
                } else {
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Ошибка загрузки файла (файл $i)."));
                    exit;
                }
            }
        }
    }
    $image = !empty($images) ? $images[0] : '';
    $images_json = !empty($images) ? json_encode($images) : null;
    $stmt = $conn->prepare("INSERT INTO products (name, category, price, discount, image, images, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssddsss", $title, $category, $price, $discount, $image, $images_json, $description);
    if ($stmt->execute()) {
        header("Location: ../admin_panel.php?tab=products&success=1");
    } else {
        header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Ошибка базы данных: " . $stmt->error));
    }
}
?>