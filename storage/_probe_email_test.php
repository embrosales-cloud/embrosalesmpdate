<?php
require 'C:/embrosales/app/bootstrap.php';
try {
    $request = support_find_request(1);
    $settings = support_settings();
    $settings['email_enabled'] = 1;
    $result = support_send_email($request ?: [], $settings);
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
