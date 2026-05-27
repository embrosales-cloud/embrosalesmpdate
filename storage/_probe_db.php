<?php
require 'C:/embrosales/app/bootstrap.php';
try {
    db();
    echo 'DB_OK';
} catch (Throwable $e) {
    echo 'DB_ERROR: ' . $e->getMessage();
}
