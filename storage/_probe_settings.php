<?php
require 'C:/embrosales/app/bootstrap.php';
try {
    echo json_encode(support_settings(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
