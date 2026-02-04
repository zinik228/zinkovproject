<?php
session_start();
require_once 'db.php';
require_once 'rating_functions.php';
header('Content-Type: application/json');
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}
if (!isset($_GET['category_id']) || !isset($_GET['sort'])) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}
$category_id = intval($_GET['category_id']);
$sort = $_GET['sort'];
if ($category_id <= 0) {
    echo json_encode(['error' => 'Invalid category ID']);
    exit;
}
$cat_stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
$cat_stmt->bind_param("i", $category_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
if ($cat_result->num_rows == 0) {
    echo json_encode(['error' => 'Category not found']);
    exit;
}
$cat_row = $cat_result->fetch_assoc();
$category_name = $cat_row['name'];
$order_clause = '';
switch($sort) {
    case 'newest':
        $order_clause = 'ORDER BY p.created_at DESC, p.id DESC';
        break;
    case 'oldest':
        $order_clause = 'ORDER BY p.created_at ASC, p.id ASC';
        break;
    case 'price_asc':
        $order_clause = 'ORDER BY (p.price * (1 - p.discount / 100)) ASC';
        break;
    case 'price_desc':
        $order_clause = 'ORDER BY (p.price * (1 - p.discount / 100)) DESC';
        break;
    case 'rating_desc':
        $order_clause = 'ORDER BY avg_rating DESC, rating_count DESC, p.id DESC';
        break;
    case 'rating_asc':
        $order_clause = 'ORDER BY avg_rating ASC, rating_count ASC, p.id ASC';
        break;
    case 'popular_desc':
        $order_clause = 'ORDER BY rating_count DESC, avg_rating DESC, p.id DESC';
        break;
    case 'popular_asc':
        $order_clause = 'ORDER BY rating_count ASC, avg_rating ASC, p.id ASC';
        break;
    default:
        $order_clause = 'ORDER BY p.created_at DESC, p.id DESC';
}
$sql = "SELECT p.*, 
        COALESCE(AVG(r.rating), 0) as avg_rating,
        COUNT(DISTINCT r.id) as rating_count
        FROM products p 
        LEFT JOIN reviews r ON p.id = r.product_id 
        WHERE p.category = ? 
        GROUP BY p.id, p.name, p.price, p.discount, p.image, p.images, p.description, p.category, p.quantity, p.created_at
        {$order_clause}";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['error' => 'SQL prepare failed: ' . $conn->error]);
    exit;
}
$stmt->bind_param("s", $category_name);
if (!$stmt->execute()) {
    echo json_encode(['error' => 'SQL execute failed: ' . $stmt->error]);
    exit;
}
$products_result = $stmt->get_result();
$products = [];
$total_count = 0;
if ($products_result && $products_result->num_rows > 0) {
    while ($product = $products_result->fetch_assoc()) {
        $final_price = $product['price'] * (1 - $product['discount'] / 100);
        $product_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
        if (!is_array($product_images)) {
            $product_images = !empty($product['image']) ? [$product['image']] : [];
        }
        $rating_data = getProductRating($product['id'], $conn);
        $stars = getStarRating($rating_data['rating']);
        $quantity = (int)$product['quantity'];
        $stock_class = '';
        $stock_text = '';
        if ($quantity > 0) {
            if ($quantity <= 5) {
                $stock_class = 'low-stock';
                $stock_text = "Осталось: {$quantity} шт.";
            } else {
                $stock_class = 'in-stock';
                $stock_text = "В наличии: {$quantity} шт.";
            }
        } else {
            $stock_class = 'out-of-stock';
            $stock_text = 'Нет в наличии';
        }
        $products[] = [
            'id' => $product['id'],
            'name' => stripslashes($product['name']),
            'price' => $product['price'],
            'final_price' => $final_price,
            'discount' => $product['discount'],
            'image' => $product['image'] ?: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjVGNUY1Ii8+CjxwYXRoIGQ9Ik03NSA3NUgxMjVWMTI1SDc1Vjc1WiIgZmlsbD0iI0NDQ0NDQyIvPgo8L3N2Zz4K',
            'images' => $product_images,
            'description' => stripslashes($product['description']),
            'category' => stripslashes($product['category']),
            'quantity' => $quantity,
            'stock_class' => $stock_class,
            'stock_text' => $stock_text,
            'rating' => $rating_data['rating'],
            'rating_count' => $rating_data['count'],
            'stars' => $stars
        ];
        $total_count++;
    }
}
echo json_encode([
    'success' => true,
    'products' => $products,
    'total_count' => $total_count
]);
?>