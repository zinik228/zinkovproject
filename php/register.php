<?php
session_start();
require_once 'db.php'; 
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $pass = $_POST['password'];
    $pass_confirm = $_POST['password_confirm'];
    $name = $conn->real_escape_string($name);
    $email = $conn->real_escape_string($email);
    if ($pass !== $pass_confirm) {
        die("Пароли не совпадают! <a href='../register.php'>Назад</a>");
    }
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        die("Такой пользователь уже существует! <a href='../login.php'>Войти</a>");
    }
    $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (full_name, email, password) VALUES ('$name', '$email', '$hashed_password')";
    if ($conn->query($sql) === TRUE) {
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['role'] = 'user';
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        header("Location: ../php/profile.php"); 
    } else {
        echo "Ошибка: " . $conn->error;
    }
}
?>