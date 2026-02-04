<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
include 'db.php';
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $result = $conn->query("SELECT * FROM products WHERE id = $id");
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        die("Продукт не найден.");
    }
} else {
    die("ID продукта не указан.");
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $category = $conn->real_escape_string($_POST['category']);
    $price = (float)$_POST['price'];
    $discount = (float)$_POST['discount'];
    $description = $conn->real_escape_string($_POST['description']);
    $current_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
    if (!is_array($current_images)) {
        $current_images = !empty($product['image']) ? [$product['image']] : [];
    }
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg');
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
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Недопустимый тип файла (файл $i)."));
                    exit;
                }
                if ($file_size > 5 * 1024 * 1024) {
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Файл слишком большой (файл $i)."));
                    exit;
                }
                $file_name = time() . '_' . $i . '_' . basename($_FILES['images']['name'][$i]);
                $target_file = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_file)) {
                    $current_images[] = 'img/' . $file_name;
                } else {
                    header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Ошибка загрузки файла (файл $i)."));
                    exit;
                }
            }
        }
    }
    $images_json = !empty($current_images) ? json_encode(array_values($current_images)) : null;
    $first_image = !empty($current_images) ? $current_images[0] : '';
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, discount=?, image=?, images=?, description=? WHERE id=?");
    $stmt->bind_param("ssddsssi", $name, $category, $price, $discount, $first_image, $images_json, $description, $id);
    if ($stmt->execute()) {
        header("Location: ../admin_panel.php?tab=products&success=1");
    } else {
        header("Location: ../admin_panel.php?tab=products&error=" . urlencode("Ошибка базы данных: " . $stmt->error));
    }
    exit();
}
$cat_result = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = array();
if ($cat_result) {
    while ($cat = $cat_result->fetch_assoc()) {
        $categories[] = $cat;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать товар — ЗинковМаркет</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo time(); ?>">
    <style>
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .edit-container h1 {
            text-align: center;
            color: #1a2b48;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #e09f3e;
            box-shadow: 0 0 0 3px rgba(224, 159, 62, 0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .form-actions button,
        .form-actions a {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        .btn-submit {
            background: #1a2b48;
            color: white;
        }
        .btn-submit:hover {
            background: #0d1624;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 43, 72, 0.3);
        }
        .btn-cancel {
            background: #f0f0f0;
            color: #333;
        }
        .btn-cancel:hover {
            background: #e0e0e0;
        }
        .image-preview {
            margin-top: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 6px;
            text-align: center;
        }
        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 4px;
        }
        .image-preview p {
            margin: 10px 0 0;
            color: #666;
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .edit-container {
                margin: 20px;
                padding: 20px;
            }
            .edit-container h1 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            .form-actions {
                flex-direction: column;
            }
            .form-actions button,
            .form-actions a {
                width: 100%;
            }
        }
    </style>
</head>
<body style="background-color: #f4f4f4;">
<div class="edit-container">
    <h1>Редактировать товар</h1>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Название товара</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars(stripslashes($product['name'])); ?>" required>
        </div>
        <div class="form-group">
            <label for="category">Категория</label>
            <select id="category" name="category" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars(stripslashes($cat['name'])); ?>" 
                        <?php echo ($cat['name'] == $product['category']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(stripslashes($cat['name'])); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="price">Цена (руб.)</label>
            <input type="number" id="price" name="price" value="<?php echo $product['price']; ?>" step="0.01" required>
        </div>
        <div class="form-group">
            <label for="discount">Скидка (%)</label>
            <input type="number" id="discount" name="discount" value="<?php echo $product['discount']; ?>" step="0.01" min="0" max="100">
        </div>
        <div class="form-group">
            <label for="images">Фотографии товара (первая - главная)</label>
            <input type="file" id="images" name="images[]" accept="image/*,.gif" multiple>
            <p style="font-size: 12px; color: #666; margin-top: 5px;">Можно загрузить несколько фото. Первая будет главной в каталоге.</p>
            <?php 
            $product_images = !empty($product['images']) ? json_decode($product['images'], true) : [];
            if (!is_array($product_images)) {
                $product_images = !empty($product['image']) ? [$product['image']] : [];
            }
            if (!empty($product_images)): 
            ?>
                <div class="image-preview" style="margin-top: 20px;">
                    <p style="text-align: left; margin-bottom: 10px; font-weight: 600;">Текущие фотографии:</p>
                    <div id="current-images" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px;">
                        <?php foreach ($product_images as $idx => $img_path): ?>
                            <?php if (file_exists('../' . $img_path)): ?>
                                <div style="position: relative; aspect-ratio: 1;">
                                    <img src="../<?php echo htmlspecialchars($img_path); ?>" alt="Photo <?php echo $idx + 1; ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;">
                                    <?php if ($idx === 0): ?>
                                        <span style="position: absolute; top: 5px; left: 5px; background: gold; color: #333; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">ГЛАВНАЯ</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="description">Описание</label>
            <textarea id="description" name="description" required><?php echo htmlspecialchars(stripslashes($product['description'])); ?></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-submit">Сохранить изменения</button>
            <a href="../admin_panel.php?tab=products" class="btn-cancel">Отмена</a>
        </div>
    </form>
</div>
</body>
</html>