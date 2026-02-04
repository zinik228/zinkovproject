<?php
function checkUserBlocked($conn) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
        return; 
    }
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT blocked FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $blocked = isset($user['blocked']) ? (int)$user['blocked'] : 0;
        if ($blocked) {
            $stmt->close();
            $current_dir = dirname($_SERVER['SCRIPT_NAME']);
            if (strpos($current_dir, '/php') !== false) {
                header("Location: ../blocked.php");
            } else {
                header("Location: blocked.php");
            }
            exit();
        }
    }
    $stmt->close();
}
?>