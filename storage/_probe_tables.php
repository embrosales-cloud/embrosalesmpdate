<?php
require 'C:/embrosales/app/bootstrap.php';
try {
    $pdo = db();
    $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
