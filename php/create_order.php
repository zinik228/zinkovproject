<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Пользователь не авторизован']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $fio = trim($_POST['fio'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $shop_id = (int)($_POST['shop_id'] ?? 0);
    $age_confirmed = (int)($_POST['age_confirmed'] ?? 0);
    if (empty($fio) || empty($phone) || $shop_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Пожалуйста, заполните все обязательные поля']);
        exit();
    }
    if (!$age_confirmed) {
        echo json_encode(['success' => false, 'message' => 'Вы должны подтвердить, что вам 18 лет']);
        exit();
    }
    $cart_json = $_POST['cart'] ?? '[]';
    $cart = json_decode($cart_json, true);
    if (empty($cart)) {
        echo json_encode(['success' => false, 'message' => 'Корзина пуста']);
        exit();
    }
    $conn->begin_transaction();
    try {
        $check_stmt = $conn->prepare("SELECT id, quantity FROM products WHERE id = ?");
        $check_stmt->bind_param("i", $product_id);
        foreach ($cart as $item) {
            $product_id = (int)($item['id'] ?? 0);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            if ($result->num_rows === 0) {
                throw new Exception("Товар с ID " . $product_id . " не найден");
            }
            $product = $result->fetch_assoc();
            if ($product['quantity'] <= 0) {
                throw new Exception("Товар с ID " . $product_id . " закончился");
            }
        }
        $total_price = 0;
        foreach ($cart as $item) {
            $total_price += (float)($item['price'] ?? 0);
        }
        $stmt = $conn->prepare("INSERT INTO orders (user_id, fio, phone, email, shop_id, total_price, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isssid", $user_id, $fio, $phone, $email, $shop_id, $total_price);
        if (!$stmt->execute()) {
            throw new Exception("Ошибка при создании заказа: " . $stmt->error);
        }
        $order_id = $conn->insert_id;
        $add_item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, price, quantity) VALUES (?, ?, ?, 1)");
        $update_qty_stmt = $conn->prepare("UPDATE products SET quantity = quantity - 1 WHERE id = ? AND quantity > 0");
        foreach ($cart as $item) {
            $product_id = (int)($item['id'] ?? 0);
            $price = (float)($item['price'] ?? 0);
            $add_item_stmt->bind_param("idi", $order_id, $product_id, $price);
            if (!$add_item_stmt->execute()) {
                throw new Exception("Ошибка при добавлении товара в заказ: " . $add_item_stmt->error);
            }
            $update_qty_stmt->bind_param("i", $product_id);
            if (!$update_qty_stmt->execute()) {
                throw new Exception("Ошибка при обновлении количества товара: " . $update_qty_stmt->error);
            }
            if ($update_qty_stmt->affected_rows === 0) {
                throw new Exception("Количество товара с ID " . $product_id . " не может быть уменьшено");
            }
        }
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Заказ успешно оформлен!',
            'order_id' => $order_id
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
}
$conn->close();
?>
