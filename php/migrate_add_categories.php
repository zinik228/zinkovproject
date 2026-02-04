<?php
require_once 'db.php';
$new_categories = [
    'Пневматические винтовки',
    'Гладкоствольное оружие',
    'Страйкбол',
    'Нарезное оружие'
];
foreach ($new_categories as $category) {
    $check_stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
    $check_stmt->bind_param("s", $category);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    if ($result->num_rows > 0) {
        echo "- Категория '$category' уже существует\n";
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $category);
        if ($stmt->execute()) {
            echo "✓ Категория '$category' добавлена\n";
        } else {
            echo "✗ Ошибка при добавлении '$category': " . $stmt->error . "\n";
        }
    }
}
echo "\nМиграция завершена!\n";
?>
