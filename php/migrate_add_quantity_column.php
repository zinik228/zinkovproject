<?php
require_once 'db.php';
$check_column = $conn->prepare("
    SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'products' AND COLUMN_NAME = 'quantity'
");
$check_column->execute();
$result = $check_column->get_result();
if ($result->num_rows == 0) {
    $alter_table = $conn->prepare("ALTER TABLE products ADD COLUMN quantity INT DEFAULT 10");
    if ($alter_table->execute()) {
        echo "Колонка quantity успешно добавлена в таблицу products\n";
    } else {
        echo "Ошибка при добавлении колонки: " . $alter_table->error . "\n";
    }
} else {
    echo "Колонка quantity уже существует\n";
}
?>
