<?php
// Проверка синтаксиса catalog.php
$file = 'catalog.php';
$output = shell_exec("php -l \"$file\" 2>&1");
echo $output;
?>
