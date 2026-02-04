<?php
require_once 'db.php';
$query = "SELECT id, name, address, phone FROM shops ORDER BY name";
$result = $conn->query($query);
$shops = [];
while ($row = $result->fetch_assoc()) {
    $shops[] = $row;
}
header('Content-Type: application/json');
echo json_encode($shops);
$conn->close();
?>
