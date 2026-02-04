<?php
require_once 'db.php';
echo "🔧 Добавление колонки image в таблицу categories...\n";
$check_column = $conn->prepare("
    SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'categories' AND COLUMN_NAME = 'image'
");
$check_column->execute();
$result = $check_column->get_result();
if ($result->num_rows == 0) {
    $alter_table = $conn->prepare("ALTER TABLE categories ADD COLUMN image VARCHAR(255) DEFAULT NULL");
    if ($alter_table->execute()) {
        echo "✅ Колонка image добавлена\n";
    } else {
        echo "❌ Ошибка при добавлении колонки: " . $alter_table->error . "\n";
    }
} else {
    echo "ℹ️ Колонка image уже существует\n";
}
$conn->close();
?>
