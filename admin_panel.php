<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Доступ запрещен. Эта страница только для администраторов. <a href='index.php'>На главную</a>");
}
require_once 'php/db.php';
$cat_result = $conn->query("SELECT id, name, image, description FROM categories ORDER BY name");
$categories = [];
if ($cat_result) {
    while ($cat = $cat_result->fetch_assoc()) {
        $categories[] = $cat;
    }
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_name'])) {
        $id = intval($_POST['id']);
        $new_name = $conn->real_escape_string($_POST['name']);
        $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $id);
        if ($stmt->execute()) {
            $message = 'Название обновлено!';
        } else {
            $message = 'Ошибка при обновлении!';
        }
        $stmt->close();
    } elseif (isset($_POST['update_description'])) {
        $id = intval($_POST['id']);
        $new_description = $_POST['description']; 
        $stmt = $conn->prepare("UPDATE categories SET description = ? WHERE id = ?");
        $stmt->bind_param("si", $new_description, $id);
        if ($stmt->execute()) {
            $message = 'Описание обновлено!';
        } else {
            $message = 'Ошибка при обновлении описания!';
        }
        $stmt->close();
    } elseif (isset($_POST['delete_category'])) {
        $id = intval($_POST['id']);
        $check_products = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category = (SELECT name FROM categories WHERE id = ?)");
        $check_products->bind_param("i", $id);
        $check_products->execute();
        $result = $check_products->get_result();
        $product_count = $result->fetch_assoc()['count'];
        $check_products->close();
        
        if ($product_count > 0) {
            $message = "Нельзя удалить категорию, в которой есть товары ($product_count шт.)!";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = 'Категория удалена!';
            } else {
                $message = 'Ошибка при удалении категории!';
            }
            $stmt->close();
        }
    } elseif (isset($_POST['block_user'])) {
        $user_id = intval($_POST['user_id']);
        $stmt = $conn->prepare("UPDATE users SET blocked = 1 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = 'Пользователь заблокирован!';
        } else {
            $message = 'Ошибка при блокировке пользователя!';
        }
        $stmt->close();
    } elseif (isset($_POST['unblock_user'])) {
        $user_id = intval($_POST['user_id']);
        $stmt = $conn->prepare("UPDATE users SET blocked = 0 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = 'Пользователь разблокирован!';
        } else {
            $message = 'Ошибка при разблокировке пользователя!';
        }
        $stmt->close();
    } elseif (isset($_POST['upload_image'])) {
        $id = intval($_POST['id']);
        if ($_FILES['image']['error'] == 0) {
            $upload_dir = 'img/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $stmt = $conn->prepare("UPDATE categories SET image = ? WHERE id = ?");
                $stmt->bind_param("si", $target_file, $id);
                if ($stmt->execute()) {
                    $message = 'Изображение загружено!';
                } else {
                    $message = 'Ошибка при сохранении в БД!';
                }
                $stmt->close();
            } else {
                $message = 'Ошибка загрузки файла.';
            }
        } else {
            $message = 'Ошибка при выборе файла.';
        }
    } elseif (isset($_POST['add_category'])) {
        $new_name = $conn->real_escape_string($_POST['new_name']);
        $new_description = $_POST['new_description'] ?? ''; // Убираем real_escape_string
        $image_path = '';
        
        if (isset($_FILES['new_image']) && $_FILES['new_image']['error'] == 0) {
            $upload_dir = 'img/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $file_extension = strtolower(pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = time() . '_0_' . uniqid() . '.' . $file_extension;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['new_image']['tmp_name'], $target_path)) {
                    $image_path = $target_path;
                }
            }
        }
        
        if ($image_path) {
            $stmt = $conn->prepare("INSERT INTO categories (name, description, image) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $new_name, $new_description, $image_path);
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $new_name, $new_description);
        }
        
        if ($stmt->execute()) {
            $message = 'Категория добавлена!';
        } else {
            $message = 'Ошибка при добавлении категории!';
        }
        $stmt->close();
    }
    $cat_result = $conn->query("SELECT id, name, image, description FROM categories ORDER BY name");
    $categories = [];
    if ($cat_result) {
        while ($cat = $cat_result->fetch_assoc()) {
            $categories[] = $cat;
        }
    }
}
$tab = $_GET['tab'] ?? 'overview';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора — ЗинковМаркет</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-grid { display: grid; grid-template-columns: 250px 1fr; gap: 30px; margin-top: 30px; }
        .admin-sidebar { background: #2c3e50; color: white; padding: 20px; border-radius: 8px; min-height: 500px; }
        .admin-sidebar a { display: block; color: #ecf0f1; text-decoration: none; padding: 10px 0; border-bottom: 1px solid #34495e; }
        .admin-sidebar a:hover { color: var(--accent); }
        .stats-card { background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 20px; }
        .admin-btn {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 2px;
        }
        .admin-btn-edit {
            background: var(--accent);
            color: white;
        }
        .admin-btn-edit:hover {
            background: #c8831f;
            transform: translateY(-1px);
        }
        .admin-btn-delete {
            background: #e31e24;
            color: white;
        }
        .admin-btn-delete:hover {
            background: #c41e3a;
            transform: translateY(-1px);
        }
        .admin-btn-role {
            background: #28a745;
            color: white;
        }
        .admin-btn-role:hover {
            background: #218838;
            transform: translateY(-1px);
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        .modal-content h3 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #333;
        }
        .modal-content label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        .modal-content input,
        .modal-content textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .modal-content textarea {
            resize: vertical;
            min-height: 80px;
        }
        .shop-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
        }
        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            margin: 2px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-edit {
            background: linear-gradient(135deg, var(--accent), #e6a429);
            color: white;
            box-shadow: 0 2px 4px rgba(255, 165, 0, 0.3);
        }
        .btn-edit:hover {
            background: linear-gradient(135deg, #e6a429, var(--accent));
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(255, 165, 0, 0.4);
        }
        .btn-delete {
            background: linear-gradient(135deg, #e31e24, #c41e3a);
            color: white;
            box-shadow: 0 2px 4px rgba(227, 30, 36, 0.3);
        }
        .btn-delete:hover {
            background: linear-gradient(135deg, #c41e3a, #e31e24);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(227, 30, 36, 0.4);
        }
        .btn-primary, .btn-secondary {
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), #e6a429);
            color: white;
            box-shadow: 0 2px 6px rgba(255, 165, 0, 0.3);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #e6a429, var(--accent));
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(255, 165, 0, 0.4);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
            box-shadow: 0 2px 6px rgba(108, 117, 125, 0.3);
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268, #6c757d);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(108, 117, 125, 0.4);
        }
        .modal-content input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
        }
        .modal-content label span {
            cursor: pointer;
            user-select: none;
        }
        .admin-btn-role-demote {
            background: #fd7e14;
            color: white;
        }
        .admin-btn-role-demote:hover {
            background: #e8650e;
            transform: translateY(-1px);
        }
        .admin-btn-block {
            background: #dc3545;
            color: white;
        }
        .admin-btn-block:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        .admin-btn-unblock {
            background: #28a745;
            color: white;
        }
        .admin-btn-unblock:hover {
            background: #218838;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <a href="index.php" class="logo">ЗИНКОВ<span>АДМИН</span></a>
            <nav class="main-nav" id="mainNav">
                <a href="catalog.php">КАТАЛОГ</a>
                <a href="sales.php">АКЦИИ</a>
                <a href="shops.php">МАГАЗИНЫ</a>
            </nav>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-menu">
                <button type="button" class="user-menu-toggle"><?php echo $_SESSION['user_name']; ?></button>
                <div class="user-menu-dropdown">
                    <a href="php/profile.php">Личный кабинет</a>
                    <a href="cart.php">Корзина <span class="cart-count">0</span></a>
                    <a href="php/logout.php">Выход</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </header>
    <main>
        <div class="admin-grid">
            <aside class="admin-sidebar">
                <h3>Управление</h3>
                <a href="?tab=overview" class="<?php echo $tab == 'overview' ? 'active' : ''; ?>">Обзор магазина</a>
                <a href="?tab=products" class="<?php echo $tab == 'products' ? 'active' : ''; ?>">Товары</a>
                <a href="?tab=categories" class="<?php echo $tab == 'categories' ? 'active' : ''; ?>">Категории</a>
                <a href="?tab=users" class="<?php echo $tab == 'users' ? 'active' : ''; ?>">Пользователи</a>
                <a href="?tab=orders" class="<?php echo $tab == 'orders' ? 'active' : ''; ?>">Заказы</a>
                <a href="?tab=shops" class="<?php echo $tab == 'shops' ? 'active' : ''; ?>">Управление магазинами</a>
            </aside>
            <section class="admin-content">
                <?php if ($tab == 'overview'): ?>
                    <h2>Обзор магазина</h2>
                    <div style="display: flex; gap: 20px;">
                        <div class="stats-card">
                            <h4>Всего заказов</h4>
                            <p style="font-size: 24px; font-weight: bold;">
                                <?php 
                                    $res = $conn->query("SELECT COUNT(*) as total FROM orders");
                                    if ($res) {
                                        $data = $res->fetch_assoc();
                                        echo $data['total'];
                                    } else {
                                        echo '0';
                                    }
                                ?>
                            </p>
                        </div>
                        <div class="stats-card">
                            <h4>Пользователей</h4>
                            <p style="font-size: 24px; font-weight: bold;">
                                <?php 
                                    $res = $conn->query("SELECT COUNT(*) as total FROM users");
                                    $data = $res->fetch_assoc();
                                    echo $data['total'];
                                ?>
                            </p>
                        </div>
                        <div class="stats-card">
                            <h4>Товаров</h4>
                            <p style="font-size: 24px; font-weight: bold;">
                                <?php 
                                    $res = $conn->query("SELECT COUNT(*) as total FROM products");
                                    if ($res) {
                                        $data = $res->fetch_assoc();
                                        echo $data['total'];
                                    } else {
                                        echo '0';
                                    }
                                ?>
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 20px;">
                        <div class="stats-card">
                            <h4>Самая крупная покупка</h4>
                            <p style="font-size: 18px;">
                                <?php 
                                    $res = $conn->query("
                                        SELECT o.id, o.total_price, o.created_at, 
                                               COALESCE(SUM(oi.price), 0) as calc_total
                                        FROM orders o
                                        LEFT JOIN order_items oi ON o.id = oi.order_id
                                        GROUP BY o.id
                                        ORDER BY COALESCE(o.total_price, COALESCE(SUM(oi.price), 0)) DESC
                                        LIMIT 1
                                    ");
                                    if ($res && $res->num_rows > 0) {
                                        $data = $res->fetch_assoc();
                                        $price = $data['total_price'] > 0 ? $data['total_price'] : $data['calc_total'];
                                        echo number_format($price, 2) . ' руб. (' . date('d.m.Y', strtotime($data['created_at'])) . ')';
                                    } else {
                                        echo 'Нет данных';
                                    }
                                ?>
                            </p>
                        </div>
                        <div class="stats-card">
                            <h4>Последняя покупка</h4>
                            <p style="font-size: 18px;">
                                <?php 
                                    $res = $conn->query("
                                        SELECT o.id, o.total_price, o.created_at,
                                               COALESCE(SUM(oi.price), 0) as calc_total
                                        FROM orders o
                                        LEFT JOIN order_items oi ON o.id = oi.order_id
                                        GROUP BY o.id
                                        ORDER BY o.created_at DESC
                                        LIMIT 1
                                    ");
                                    if ($res && $res->num_rows > 0) {
                                        $data = $res->fetch_assoc();
                                        $price = $data['total_price'] > 0 ? $data['total_price'] : $data['calc_total'];
                                        echo number_format($price, 2) . ' руб. (' . date('d.m.Y', strtotime($data['created_at'])) . ')';
                                    } else {
                                        echo 'Нет данных';
                                    }
                                ?>
                            </p>
                        </div>
                        <div class="stats-card">
                            <h4>Последний зарегистрированный пользователь</h4>
                            <p style="font-size: 18px;">
                                <?php 
                                    $res = $conn->query("SELECT full_name, created_at FROM users ORDER BY created_at DESC LIMIT 1");
                                    if ($res->num_rows > 0) {
                                        $data = $res->fetch_assoc();
                                        echo $data['full_name'] . ' (' . date('d.m.Y', strtotime($data['created_at'])) . ')';
                                    } else {
                                        echo 'Нет данных';
                                    }
                                ?>
                            </p>
                        </div>
                    </div>
                <?php elseif ($tab == 'products'): ?>
                    <h2>Управление товарами</h2>
                    <?php if (isset($_GET['success'])): ?>
                        <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 20px;">
                            Товар успешно добавлен!
                        </div>
                    <?php elseif (isset($_GET['error'])): ?>
                        <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 20px;">
                            Ошибка: <?php echo htmlspecialchars($_GET['error']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="stats-card">
                        <h3>Добавить новый товар</h3>
                        <form action="php/add_product.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px; max-width: 400px;">
                            <input type="text" name="title" placeholder="Название товара" required>
                            <select name="category" required>
                                <?php
                                $cat_result = $conn->query("SELECT * FROM categories ORDER BY name");
                                if ($cat_result) {
                                    while ($cat = $cat_result->fetch_assoc()) {
                                        echo "<option value='{$cat['name']}'>{$cat['name']}</option>";
                                    }
                                }
                                ?>
                            </select>
                            <input type="number" name="price" placeholder="Цена" step="0.01" required>
                            <input type="number" name="discount" placeholder="Скидка (%)" step="0.01" min="0" max="100">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">Фотографии (первая будет главной):</div>
                            <input type="file" name="images[]" accept="image/*,.gif" multiple>
                            <textarea name="description" placeholder="Описание"></textarea>
                            <button type="submit" class="btn">Добавить в базу</button>
                        </form>
                    </div>
                    <div class="stats-card">
                        <h3>Список товаров</h3>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f4f4f4;">
                                    <th style="border: 1px solid #ddd; padding: 8px;">ID</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Название</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Категория</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Цена</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Скидка</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Количество</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Заказы</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = $conn->query("SELECT p.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id = p.id) as orders_count FROM products p ORDER BY p.id DESC");
                                if ($result) {
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['id']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['name']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['category']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['price']} руб.</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['discount']}%</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>";
                                        echo "<input type='number' data-product-id='{$row['id']}' value='" . (int)$row['quantity'] . "' min='0' class='qty-input' style='width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 4px;'>";
                                        echo "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px; text-align: center;'>" . (int)$row['orders_count'] . "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>";
                                        echo "<a href='php/edit_product.php?id={$row['id']}' class='admin-btn admin-btn-edit'>Редактировать</a>";
                                        echo "<a href='php/delete_product.php?id={$row['id']}' class='admin-btn admin-btn-delete' onclick=\"return confirm('Вы уверены?')\">Удалить</a>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8' style='border: 1px solid #ddd; padding: 8px; text-align: center;'>Таблица товаров не существует</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($tab == 'categories'): ?>
                    <h2>Управление категориями</h2>
                    <?php if (isset($message)) echo "<p style='color: green; font-weight: bold;'>$message</p>"; ?>
                    <div class="stats-card" style="margin-bottom: 30px;">
                        <h3>Добавить новую категорию</h3>
                        <form action="?tab=categories" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px; max-width: 400px;">
                            <input type="text" name="new_name" placeholder="Название категории" required>
                            <textarea name="new_description" placeholder="Описание категории (необязательно)" style="min-height: 80px; resize: vertical;"></textarea>
                            <input type="file" name="new_image" accept="image/*,.gif" style="padding: 5px;">
                            <button type="submit" name="add_category" class="admin-btn admin-btn-role">Добавить категорию</button>
                        </form>
                    </div>
                    <h3>Существующие категории</h3>
                    <div class="categories-grid">
                        <?php foreach ($categories as $cat): ?>
                        <div class="cat-card">
                            <div class="cat-image">
                                <?php if (!empty($cat['image']) && file_exists($cat['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($cat['image']); ?>" alt="Фото категории" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                <?php endif; ?>
                            </div>
                            <div class="cat-title"><?php echo htmlspecialchars($cat['name']); ?></div>
                            <div style="padding: 10px; text-align: center;">
                                <form action="?tab=categories" method="POST" style="margin-bottom: 10px;">
                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($cat['name']); ?>" style="width: 100%; padding: 5px; margin-bottom: 5px;">
                                    <button type="submit" name="update_name" class="admin-btn admin-btn-edit" style="width: 100%;">Обновить название</button>
                                </form>
                                <form action="?tab=categories" method="POST" style="margin-bottom: 10px;">
                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                    <textarea name="description" placeholder="Описание категории" style="width: 100%; padding: 5px; margin-bottom: 5px; min-height: 80px; resize: vertical;"><?php echo htmlspecialchars($cat['description'] ?? ''); ?></textarea>
                                    <button type="submit" name="update_description" class="admin-btn admin-btn-edit" style="width: 100%;">Обновить описание</button>
                                </form>
                                <form action="?tab=categories" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                    <input type="file" name="image" accept="image/*,.gif" style="width: 100%; margin-bottom: 5px;">
                                    <button type="submit" name="upload_image" class="admin-btn admin-btn-role" style="width: 100%;">Загрузить фото</button>
                                </form>
                                <form action="?tab=categories" method="POST" style="margin-top: 10px;" onsubmit="return confirm('Вы уверены, что хотите удалить эту категорию?');">
                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                    <button type="submit" name="delete_category" class="admin-btn admin-btn-delete" style="width: 100%;">Удалить категорию</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($tab == 'users'): ?>
                    <h2>Управление пользователями</h2>
                    <div class="stats-card">
                        <h3>Список пользователей</h3>
                        <?php if (isset($message)) echo "<p style='color: green; font-weight: bold;'>$message</p>"; ?>
                        <?php if (isset($_SESSION['success'])): ?>
                            <p style='color: green; font-weight: bold;'><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error'])): ?>
                            <p style='color: red; font-weight: bold;'><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                        <?php endif; ?>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f4f4f4;">
                                    <th style="border: 1px solid #ddd; padding: 8px;">ID</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Имя</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Email</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Роль</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Статус</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Дата регистрации</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Заказы</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = $conn->query("SELECT u.*, COUNT(o.id) as orders_count FROM users u LEFT JOIN orders o ON o.user_id = u.id GROUP BY u.id ORDER BY u.id DESC");
                                if ($result) {
                                    while ($row = $result->fetch_assoc()) {
                                        $blocked = isset($row['blocked']) ? (int)$row['blocked'] : 0;
                                        echo "<tr>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['id']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['full_name']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['email']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['role']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px; text-align: center;'>";
                                        if ($blocked) {
                                            echo "<span style='color: red; font-weight: bold;'>Заблокирован</span>";
                                        } else {
                                            echo "<span style='color: green; font-weight: bold;'>Активен</span>";
                                        }
                                        echo "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . date('d.m.Y', strtotime($row['created_at'])) . "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px; text-align: center;'>" . (int)$row['orders_count'] . "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>";
                                        if ($row['role'] == 'user' && !$blocked) {
                                            echo "<a href='php/change_role.php?id={$row['id']}&role=admin' class='admin-btn admin-btn-role'>Сделать админом</a>";
                                        } elseif ($row['role'] == 'admin') {
                                            echo "<a href='php/change_role.php?id={$row['id']}&role=user' class='admin-btn admin-btn-role-demote'>Сделать пользователем</a>";
                                        }
                                        if ($row['role'] == 'user') {
                                            if ($blocked) {
                                                echo "<form method='POST' style='display: inline;'>";
                                                echo "<input type='hidden' name='user_id' value='{$row['id']}'>";
                                                echo "<button type='submit' name='unblock_user' class='admin-btn admin-btn-unblock'>Разблокировать</button>";
                                                echo "</form>";
                                            } else {
                                                echo "<form method='POST' style='display: inline;'>";
                                                echo "<input type='hidden' name='user_id' value='{$row['id']}'>";
                                                echo "<button type='submit' name='block_user' class='admin-btn admin-btn-block' onclick='return confirm(\"Вы уверены, что хотите заблокировать этого пользователя?\")'>Заблокировать</button>";
                                                echo "</form>";
                                            }
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8' style='border: 1px solid #ddd; padding: 8px; text-align: center;'>Таблица пользователей не существует</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($tab == 'orders'): ?>
                    <h2>Управление заказами</h2>
                    <div class="stats-card">
                        <h3>Список заказов</h3>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f4f4f4;">
                                    <th style="border: 1px solid #ddd; padding: 8px;">ID</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">ФИО</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Телефон</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Магазин</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Товары</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Статус</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Дата</th>
                                    <th style="border: 1px solid #ddd; padding: 8px;">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = $conn->query("
                                    SELECT o.id, o.fio, o.phone, o.email, o.status, o.created_at, s.name as shop_name 
                                    FROM orders o
                                    LEFT JOIN shops s ON o.shop_id = s.id
                                    ORDER BY o.created_at DESC
                                ");
                                if ($result && $result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $items_result = $conn->query("SELECT p.name as product_name, oi.price FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = {$row['id']}");
                                        $items = [];
                                        $total = 0;
                                        if ($items_result) {
                                            while ($item = $items_result->fetch_assoc()) {
                                                $items[] = $item['product_name'];
                                                $total += (float)$item['price'];
                                            }
                                        }
                                        $items_str = implode(', ', $items);
                                        echo "<tr>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['id']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['fio']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['phone']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>{$row['shop_name']}</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px; font-size: 12px;'>$items_str</td>";
                                        $status_map = [
                                            'pending' => 'Ожидание обработки',
                                            'completed' => 'Завершен',
                                            'cancelled' => 'Отменен'
                                        ];
                                        $status_label = isset($status_map[$row['status']]) ? $status_map[$row['status']] : $row['status'];
                                        $status_color = $row['status'] == 'pending' ? 'orange' : ($row['status'] == 'completed' ? 'green' : 'red');
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'><span style='background: $status_color; color: white; padding: 3px 8px; border-radius: 4px;'>$status_label</span></td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>" . date('d.m.Y H:i', strtotime($row['created_at'])) . "</td>";
                                        echo "<td style='border: 1px solid #ddd; padding: 8px;'>";
                                        if ($row['status'] == 'pending') {
                                            echo "<a class='admin-btn admin-btn-role' href='php/change_order_status.php?id={$row['id']}&status=completed'>Завершить</a>";
                                            echo "<a class='admin-btn admin-btn-delete' href='php/change_order_status.php?id={$row['id']}&status=cancelled'>Отменить</a>";
                                        } else {
                                            echo $row['status'] == 'completed' ? 'Завершен' : 'Отменен';
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8' style='border: 1px solid #ddd; padding: 8px; text-align: center;'>Заказов не найдено</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($tab == 'shops'): ?>
                    <h2>Управление магазинами</h2>
                    <?php
                    $create_table_sql = "CREATE TABLE IF NOT EXISTS shops (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(255) NOT NULL,
                        address TEXT NOT NULL,
                        working_hours VARCHAR(255) NOT NULL,
                        phone VARCHAR(50) NOT NULL,
                        description TEXT,
                        map_iframe TEXT,
                        is_main_warehouse BOOLEAN DEFAULT FALSE,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )";
                    $conn->query($create_table_sql);
                    $columns_to_check = [
                        'working_hours' => 'VARCHAR(255) NOT NULL DEFAULT ""',
                        'phone' => 'VARCHAR(50) NOT NULL DEFAULT ""',
                        'description' => 'TEXT',
                        'map_iframe' => 'TEXT',
                        'is_main_warehouse' => 'BOOLEAN DEFAULT FALSE',
                        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                    ];
                    foreach ($columns_to_check as $column => $definition) {
                        $check_column = $conn->query("SHOW COLUMNS FROM shops LIKE '$column'");
                        if ($check_column && $check_column->num_rows == 0) {
                            $conn->query("ALTER TABLE shops ADD COLUMN $column $definition");
                        }
                    }
                    $shops_result = $conn->query("SELECT * FROM shops ORDER BY is_main_warehouse DESC, name ASC");
                    ?>
                    <div class="admin-section">
                        <button class="btn-primary" onclick="showAddShopForm()" style="margin-bottom: 20px;">
                            Добавить магазин
                        </button>
                        <div class="shops-list" style="margin-top: 20px;">
                            <?php if ($shops_result && $shops_result->num_rows > 0): ?>
                                <?php while ($shop = $shops_result->fetch_assoc()): ?>
                                    <div class="shop-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 20px; background: white;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                            <div>
                                                <h3 style="margin: 0 0 5px 0; color: #333;">
                                                    <?php echo htmlspecialchars($shop['name']); ?>
                                                    <?php if ($shop['is_main_warehouse']): ?>
                                                        <span style="background: #ff9800; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; margin-left: 10px;">Центральный склад</span>
                                                    <?php endif; ?>
                                                </h3>
                                                <p style="margin: 0; color: #666; font-size: 14px;">ID: <?php echo $shop['id']; ?></p>
                                            </div>
                                            <div style="display: flex; gap: 10px;">
                                                <button class="btn-edit" onclick="editShop(<?php echo $shop['id']; ?>)">
                                                    Редактировать
                                                </button>
                                                <button class="btn-delete" onclick="deleteShop(<?php echo $shop['id']; ?>, '<?php echo htmlspecialchars($shop['name']); ?>')">
                                                    Удалить
                                                </button>
                                            </div>
                                        </div>
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                                            <div>
                                                <strong>Адрес:</strong><br>
                                                <?php echo htmlspecialchars($shop['address']); ?>
                                            </div>
                                            <div>
                                                <strong>Режим работы:</strong><br>
                                                <?php echo htmlspecialchars($shop['working_hours'] ?? 'Не указан'); ?>
                                            </div>
                                            <div>
                                                <strong>Телефон:</strong><br>
                                                <?php echo htmlspecialchars($shop['phone'] ?? 'Не указан'); ?>
                                            </div>
                                            <div>
                                                <strong>Создан:</strong><br>
                                                <?php echo date('d.m.Y H:i', strtotime($shop['created_at'])); ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($shop['description'])): ?>
                                            <div style="margin-bottom: 15px;">
                                                <strong>Описание:</strong><br>
                                                <?php echo htmlspecialchars($shop['description']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($shop['map_iframe'])): ?>
                                            <div>
                                                <strong>Карта:</strong><br>
                                                <div style="max-width: 100%; overflow: hidden; border-radius: 8px; margin-top: 10px;">
                                                    <?php echo $shop['map_iframe']; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: #666; text-align: center; padding: 40px;">Магазины не добавлены</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="addShopModal" class="modal" style="display: none;">
                        <div class="modal-content" style="max-width: 800px;">
                            <h3>Добавить магазин</h3>
                            <form action="php/add_shop.php" method="POST">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                    <div>
                                        <label>Название магазина *</label>
                                        <input type="text" name="name" required placeholder="ЗинковМаркет Сарапул">
                                    </div>
                                    <div>
                                        <label>Телефон *</label>
                                        <input type="text" name="phone" required placeholder="+7 (3412) 00-00-00">
                                    </div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Адрес *</label>
                                    <input type="text" name="address" required placeholder="г. Сарапул, ул. Примерная, д. 11">
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Режим работы *</label>
                                    <input type="text" name="working_hours" required placeholder="Пн-Вс: 09:00 — 21:00">
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Описание</label>
                                    <textarea name="description" rows="3" placeholder="Основной сервисный центр и самый большой выставочный зал оружия..."></textarea>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Код карты (iframe)</label>
                                    <textarea name="map_iframe" rows="3" placeholder="<iframe src=&quot;...&quot;></iframe>" style="font-family: monospace; font-size: 12px;"></textarea>
                                    <small style="color: #666; font-size: 11px;">Вставьте код iframe карты. Размеры будут автоматически адаптированы.</small>
                                </div>
                                <div style="margin-bottom: 20px;">
                                    <label style="display: flex; align-items: center; gap: 8px; justify-content: flex-start;">
                                        <input type="checkbox" name="is_main_warehouse" value="1">
                                        <span>Центральный склад (только один может быть активным)</span>
                                    </label>
                                </div>
                                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                    <button type="submit" class="btn-primary" style="min-width: 160px;">
                                        Добавить магазин
                                    </button>
                                    <button type="button" class="btn-secondary" onclick="closeAddShopModal()" style="min-width: 160px;">
                                        Отмена
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div id="editShopModal" class="modal" style="display: none;">
                        <div class="modal-content" style="max-width: 800px;">
                            <h3>Редактировать магазин</h3>
                            <form action="php/edit_shop.php" method="POST" id="editShopForm">
                                <input type="hidden" name="shop_id" id="edit_shop_id">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                    <div>
                                        <label>Название магазина *</label>
                                        <input type="text" name="name" id="edit_name" required>
                                    </div>
                                    <div>
                                        <label>Телефон *</label>
                                        <input type="text" name="phone" id="edit_phone" required>
                                    </div>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Адрес *</label>
                                    <input type="text" name="address" id="edit_address" required>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Режим работы *</label>
                                    <input type="text" name="working_hours" id="edit_working_hours" required>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Описание</label>
                                    <textarea name="description" id="edit_description" rows="3"></textarea>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label>Код карты (iframe)</label>
                                    <textarea name="map_iframe" id="edit_map_iframe" rows="3" style="font-family: monospace; font-size: 12px;"></textarea>
                                    <small style="color: #666; font-size: 11px;">Вставьте код iframe карты. Размеры будут автоматически адаптированы.</small>
                                </div>
                                <div style="margin-bottom: 20px;">
                                    <label style="display: flex; align-items: center; gap: 8px; justify-content: flex-start;">
                                        <input type="checkbox" name="is_main_warehouse" id="edit_is_main_warehouse" value="1">
                                        <span>Центральный склад (только один может быть активным)</span>
                                    </label>
                                </div>
                                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                    <button type="submit" class="btn-primary" style="min-width: 160px;">
                                        Сохранить изменения
                                    </button>
                                    <button type="button" class="btn-secondary" onclick="closeEditShopModal()" style="min-width: 160px;">
                                        Отмена
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
<?php include 'footer.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        window.addEventListener('scroll', function() {
            const scrollBtn = document.querySelector('.scroll-to-top');
            if (window.scrollY > 300) {
                scrollBtn.classList.add('show');
            } else {
                scrollBtn.classList.remove('show');
            }
        });
        document.querySelector('.scroll-to-top').addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        function updateCartCount() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            const totalCount = cart.reduce((total, item) => total + (item.quantity || 1), 0);
            const countElements = document.querySelectorAll('.cart-count');
            countElements.forEach(el => el.textContent = totalCount);
        }
        updateCartCount();
        const qtyInputs = document.querySelectorAll('.qty-input');
        qtyInputs.forEach(input => {
            let timeout;
            input.addEventListener('change', function() {
                const productId = this.dataset.productId;
                const quantity = parseInt(this.value) || 0;
                fetch('php/update_product_quantity.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'product_id=' + productId + '&quantity=' + quantity
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Количество товара обновлено');
                    } else {
                        alert('Ошибка: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка при обновлении количества товара');
                });
            });
        });
    });
    function showAddShopForm() {
        document.getElementById('addShopModal').style.display = 'flex';
    }
    function closeAddShopModal() {
        document.getElementById('addShopModal').style.display = 'none';
    }
    function cleanIframeCode(iframeCode) {
        if (!iframeCode) return '';
        let cleaned = iframeCode.replace(/width\s*=\s*["'][^"']*["']/gi, '');
        cleaned = cleaned.replace(/height\s*=\s*["'][^"']*["']/gi, '');
        cleaned = cleaned.replace(/style\s*=\s*["'][^"']*["']/gi, '');
        return cleaned.trim();
    }
    function editShop(shopId) {
        fetch(`php/edit_shop.php?id=${shopId}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Ошибка: ' + data.error);
                    return;
                }
                document.getElementById('edit_shop_id').value = data.id;
                document.getElementById('edit_name').value = data.name || '';
                document.getElementById('edit_address').value = data.address || '';
                document.getElementById('edit_working_hours').value = data.working_hours || '';
                document.getElementById('edit_phone').value = data.phone || '';
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('edit_map_iframe').value = data.map_iframe || '';
                document.getElementById('edit_is_main_warehouse').checked = data.is_main_warehouse == 1;
                document.getElementById('editShopModal').style.display = 'flex';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Ошибка при загрузке данных магазина');
            });
    }
    function closeEditShopModal() {
        document.getElementById('editShopModal').style.display = 'none';
    }
    function deleteShop(shopId, shopName) {
        if (confirm(`Вы уверены, что хотите удалить магазин "${shopName}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'php/delete_shop.php';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'shop_id';
            input.value = shopId;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
    window.addEventListener('click', function(event) {
        const addModal = document.getElementById('addShopModal');
        const editModal = document.getElementById('editShopModal');
        if (event.target === addModal) {
            closeAddShopModal();
        }
        if (event.target === editModal) {
            closeEditShopModal();
        }
    });
</script>
<button class="scroll-to-top">↑</button>
</body>
</html>
