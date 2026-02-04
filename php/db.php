<?php
$host = 'localhost';
$db   = 'zinkov_market';
$user = 'root';      
$pass = '';          
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Ошибка подключения к базе: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>