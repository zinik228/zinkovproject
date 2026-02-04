<?php
session_start();
require_once 'db.php';
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM products WHERE id = $id");
    header("Location: ../admin_panel.php?tab=products");
}
?>