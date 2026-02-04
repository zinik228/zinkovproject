<?php
session_start();
require_once 'db.php';
require_once 'rating_functions.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = intval($_POST['product_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $comment = $_POST['comment'] ?? '';
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'need_login']);
        exit;
    }
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'error' => 'invalid_rating']);
        exit;
    }
    if ($product_id < 1) {
        echo json_encode(['success' => false, 'error' => 'invalid_product']);
        exit;
    }
    $user_id = $_SESSION['user_id'];
    $check_stmt = $conn->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $product_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        $update_stmt = $conn->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE product_id = ? AND user_id = ?");
        $update_stmt->bind_param("isii", $rating, $comment, $product_id, $user_id);
        if (!$update_stmt->execute()) {
            echo json_encode(['success' => false, 'error' => 'update_failed']);
            exit;
        }
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("iiis", $product_id, $user_id, $rating, $comment);
        if (!$insert_stmt->execute()) {
            error_log('Добавление отзыва не удалось: ' . $insert_stmt->error);
            echo json_encode(['success' => false, 'error' => 'insert_failed']);
            exit;
        }
    }
    echo json_encode(['success' => true, 'message' => 'review_added']);
    exit;
} else {
    echo json_encode(['success' => false, 'error' => 'invalid_method']);
}
?>
