<?php
session_start();
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $pass = $_POST['password'];
    $email = $conn->real_escape_string($email);
    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($pass, $user['password'])) {
            $blocked = isset($user['blocked']) ? (int)$user['blocked'] : 0;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            if ($blocked && $user['role'] !== 'admin') {
                header("Location: ../blocked.php");
                exit();
            }
            if ($user['role'] == 'admin') {
                header("Location: ../admin_panel.php");
            } else {
                header("Location: ../php/profile.php");
            }
            exit();
        } else {
            header("Location: ../login.php?error=wrong_pass");
            exit();
        }
    } else {
        header("Location: ../login.php?error=no_user");
        exit();
    }
}
?>