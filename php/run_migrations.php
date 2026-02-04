<?php
require_once 'db.php';
echo "Запуск миграций...\n\n";
echo "Добавляю колонку category_id в таблицу products...\n";
$check_column = $conn->prepare("
    SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'products' AND COLUMN_NAME = 'category_id'
");
$check_column->execute();
$result = $check_column->get_result();
if ($result->num_rows == 0) {
    $alter_table = $conn->prepare("ALTER TABLE products ADD COLUMN category_id INT AFTER id");
    if ($alter_table->execute()) {
        echo "Колонка category_id добавлена\n";
        $update_query = "
            UPDATE products p 
            LEFT JOIN categories c ON p.category = c.name 
            SET p.category_id = c.id
        ";
        if ($conn->query($update_query)) {
            echo "Существующие товары обновлены\n";
        } else {
            echo "Ошибка при обновлении товаров: " . $conn->error . "\n";
        }
    } else {
        echo "Ошибка при добавлении колонки: " . $alter_table->error . "\n";
    }
} else {
    echo "Колонка category_id уже существует\n";
}
echo "\nВсе миграции завершены!\n";
$conn->close();
?>
