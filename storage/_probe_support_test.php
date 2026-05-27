<?php
require 'C:/embrosales/app/bootstrap.php';
try {
    $record = support_prepare_request_record('sales', [
        'name' => 'Codex Test',
        'phone' => '9999999999',
        'email' => 'test@example.com',
        'machine_type' => 'SWF',
        'machine_model' => 'Test Model',
        'requirement' => 'Local test submission',
    ], []);
    $request = support_insert_request($record);
    $whatsapp = support_generate_whatsapp_url($request, [
        'whatsapp_enabled' => 1,
        'whatsapp_number' => '919999999999',
    ]);
    $emailResult = support_send_email($request, support_settings());
    echo json_encode([
        'request_id' => $request['id'],
        'type' => $request['type'],
        'stored_images' => $request['images_list'],
        'whatsapp_url' => $whatsapp,
        'email_result' => $emailResult,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
