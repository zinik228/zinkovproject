<?php
function getProductRating($product_id, $conn) {
    $result = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE product_id = $product_id");
    if ($result && $row = $result->fetch_assoc()) {
        $avg_rating = $row['avg_rating'] ?? 0;
        $count = $row['count'] ?? 0;
        return array(
            'rating' => round($avg_rating, 1),
            'count' => $count
        );
    }
    return array('rating' => 0, 'count' => 0);
}
function getStarRating($rating) {
    $full_stars = round($rating);
    $stars = str_repeat('★', $full_stars);
    $empty_stars = 5 - $full_stars;
    $stars .= str_repeat('☆', $empty_stars);
    return $stars;
}
function displayRating($product_id, $conn) {
    $data = getProductRating($product_id, $conn);
    $stars = getStarRating($data['rating']);
    $count_text = $data['count'] > 0 ? " ({$data['rating']}, {$data['count']} отзывов)" : " (Нет отзывов)";
    return $stars . $count_text;
}
?>
