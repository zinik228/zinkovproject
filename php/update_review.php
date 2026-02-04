<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}
$review_id = intval($_POST['review_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = $_POST['comment'] ?? '';
$user_id = $_SESSION['user_id'];
if ($review_id < 1) {
    echo json_encode(['success' => false, 'error' => 'Invalid review ID']);
    exit;
}
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'error' => 'Invalid rating']);
    exit;
}
$check_stmt = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
$check_stmt->bind_param("ii", $review_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
if ($check_result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Review not found or access denied']);
    exit;
}
$stmt = $conn->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
$stmt->bind_param("isii", $rating, $comment, $review_id, $user_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Review updated']);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
?>
