<?php
require_once 'db.php';
header('Content-Type: application/json');
if (!isset($_SESSION)) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['has_review' => false]);
    exit;
}
$product_id = intval($_GET['product_id'] ?? 0);
$user_id = $_SESSION['user_id'];
if ($product_id < 1) {
    echo json_encode(['has_review' => false, 'error' => 'Invalid product ID']);
    exit;
}
$stmt = $conn->prepare("SELECT id, rating, comment FROM reviews WHERE product_id = ? AND user_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $review = $result->fetch_assoc();
    echo json_encode([
        'has_review' => true,
        'review_id' => $review['id'],
        'rating' => $review['rating'],
        'comment' => $review['comment']
    ]);
} else {
    echo json_encode(['has_review' => false]);
}
?>
