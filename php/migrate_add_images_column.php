<?php
require_once 'db.php';
$result = $conn->query("SHOW COLUMNS FROM products LIKE 'images'");
if ($result && $result->num_rows > 0) {
    echo "✅ Колонка 'images' уже существует!";
    exit;
}
$sql = "ALTER TABLE products ADD COLUMN images JSON DEFAULT NULL AFTER image";
if ($conn->query($sql) === TRUE) {
    echo "✅ Колонка 'images' успешно добавлена в таблицу products!";
    $sql_update = "UPDATE products SET images = JSON_ARRAY(image) WHERE image IS NOT NULL AND image != ''";
    if ($conn->query($sql_update) === TRUE) {
        echo "<br>✅ Существующие товары обновлены - image перемещено в images[0]";
    } else {
        echo "<br>⚠️ Ошибка при обновлении существующих товаров: " . $conn->error;
    }
} else {
    echo "❌ Ошибка при добавлении колонки: " . $conn->error;
}
$conn->close();
?>
