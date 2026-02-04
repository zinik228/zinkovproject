<?php
// Простая страница для инициализации таблицы магазинов
require_once 'php/db.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Инициализация магазинов</title></head><body>";
echo "<h2>Инициализация таблицы магазинов</h2>";

// Создаем таблицу магазинов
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
    echo "<p style='color: green;'>Таблица shops создана успешно</p>";
    
    // Проверяем и добавляем недостающие колонки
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
            if ($conn->query("ALTER TABLE shops ADD COLUMN $column $definition")) {
                echo "<p style='color: blue;'>Добавлена колонка: $column</p>";
            }
        }
    }
    
    // Добавляем пример магазина, если таблица пустая
    $check = $conn->query("SELECT COUNT(*) as count FROM shops");
    if ($check) {
        $row = $check->fetch_assoc();
        
        if ($row['count'] == 0) {
            $insert_sql = "INSERT INTO shops (name, address, working_hours, phone, description, map_iframe, is_main_warehouse) VALUES 
            ('ЗинковМаркет Сарапул', 'г. Сарапул, ул. Примерная, д. 11', 'Пн-Вс: 09:00 — 21:00', '+7 (3412) 00-00-00', 'Основной сервисный центр и самый большой выставочный зал оружия. Более 5000 наименований в наличии.', '<iframe src=\"https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2345.123!2d53.123!3d56.456!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNTbCsDI3JzIyLjQiTiA1M8KwMDcnMjMuNCJF!5e0!3m2!1sru!2sru!4v1234567890123!5m2!1sru!2sru\" width=\"100%\" height=\"300\" style=\"border:0;\" allowfullscreen=\"\" loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\"></iframe>', TRUE)";
            
            if ($conn->query($insert_sql) === TRUE) {
                echo "<p style='color: green;'>Пример магазина добавлен успешно</p>";
            } else {
                echo "<p style='color: red;'>Ошибка при добавлении примера: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>В таблице уже есть {$row['count']} магазин(ов)</p>";
        }
    }
} else {
    echo "<p style='color: red;'>Ошибка при создании таблицы: " . $conn->error . "</p>";
}

echo "<br><br>";
echo "<a href='admin_panel.php?tab=shops' style='display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin: 5px;'>Перейти к управлению магазинами</a>";
echo "<a href='shops.php' style='display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; margin: 5px;'>Посмотреть страницу магазинов</a>";
echo "<a href='index.php' style='display: inline-block; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; margin: 5px;'>На главную</a>";

echo "</body></html>";

$conn->close();
?>