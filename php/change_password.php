<?php
error_reporting(E_ALL & ~E_NOTICE);
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['error'] = 'Все поля обязательны для заполнения';
    } elseif (strlen($new_password) < 6) {
        $_SESSION['error'] = 'Новый пароль должен быть не менее 6 символов';
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['error'] = 'Пароли не совпадают';
    } else {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $_SESSION['error'] = 'Пользователь не найден';
        } else {
            $user = $result->fetch_assoc();
            if (!password_verify($old_password, $user['password'])) {
                $_SESSION['error'] = 'Неверный текущий пароль';
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $user_id);
                if ($update_stmt->execute()) {
                    $_SESSION['success'] = 'Пароль успешно изменен!';
                } else {
                    $_SESSION['error'] = 'Ошибка при изменении пароля';
                }
            }
        }
    }
    header("Location: profile.php");
    exit();
}
$conn->close();
?>
