<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'rating_functions.php';
$product_id = intval($_GET['product_id'] ?? 0);
if ($product_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product ID']);
    exit;
}
$stmt = $conn->prepare("SELECT r.*, u.full_name FROM reviews r 
                       JOIN users u ON r.user_id = u.id 
                       WHERE r.product_id = ? 
                       ORDER BY r.created_at DESC");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = [];
if ($result) {
    while ($review = $result->fetch_assoc()) {
        $stars = getStarRating($review['rating']);
        $reviews[] = [
            'user_name' => $review['full_name'],
            'rating' => $review['rating'],
            'stars' => $stars,
            'comment' => $review['comment'],
            'created_at' => date('d.m.Y', strtotime($review['created_at']))
        ];
    }
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($reviews);
?>
