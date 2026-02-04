<?php
require_once 'db.php';
$sql = "ALTER TABLE users ADD COLUMN blocked TINYINT(1) DEFAULT 0";
if ($conn->query($sql) === TRUE) {
    echo "Колонка 'blocked' успешно добавлена в таблицу users\n";
} else {
    if (strpos($conn->error, "Duplicate column name") !== false) {
        echo "Колонка 'blocked' уже существует\n";
    } else {
        echo "Ошибка: " . $conn->error . "\n";
    }
}
$conn->close();
?>