<?php
require_once 'db.php';
$sql = "CREATE TABLE IF NOT EXISTS shops (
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
if ($conn->query($sql) === TRUE) {
    echo "Таблица shops создана успешно<br>";
    $check = $conn->query("SELECT COUNT(*) as count FROM shops");
    $row = $check->fetch_assoc();
    if ($row['count'] == 0) {
        $insert_sql = "INSERT INTO shops (name, address, working_hours, phone, description, map_iframe, is_main_warehouse) VALUES 
        ('ЗинковМаркет Сарапул', 'г. Сарапул, ул. Примерная, д. 11', 'Пн-Вс: 09:00 — 21:00', '+7 (3412) 00-00-00', 'Основной сервисный центр и самый большой выставочный зал оружия. Более 5000 наименований в наличии.', '<iframe src=\"https:
        if ($conn->query($insert_sql) === TRUE) {
            echo "Пример магазина добавлен успешно<br>";
        } else {
            echo "Ошибка при добавлении примера: " . $conn->error . "<br>";
        }
    }
} else {
    echo "Ошибка при создании таблицы: " . $conn->error . "<br>";
}
$conn->close();
?>