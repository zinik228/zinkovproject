<?php
require_once 'db.php';
$result = $conn->query("DESCRIBE orders");
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo "Существующие колонны:\n";
print_r($columns);
$alter_queries = [
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS fio VARCHAR(255) AFTER user_id",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER fio",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS email VARCHAR(255) AFTER phone",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS shop_id INT AFTER email",
];
foreach ($alter_queries as $query) {
    if ($conn->query($query)) {
        echo "✓ Колонна добавлена\n";
    } else {
        echo "✗ Ошибка: " . $conn->error . "\n";
    }
}
$conn->close();
?>
