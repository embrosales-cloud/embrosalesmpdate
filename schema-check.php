<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');

$expected = [
    'support_requests' => [
        'id',
        'type',
        'name',
        'phone',
        'email',
        'machine_type',
        'machine_model',
        'part_name',
        'description',
        'location',
        'preferred_time',
        'urgency',
        'images',
        'created_at',
    ],
    'settings' => [
        'id',
        'smtp_host',
        'smtp_port',
        'smtp_email',
        'smtp_password',
        'whatsapp_number',
        'whatsapp_enabled',
        'email_enabled',
        'sales_email_1',
        'sales_email_2',
        'service_email_1',
        'service_email_2',
        'spare_email_1',
        'spare_email_2',
    ],
];

try {
    $pdo = db();
    echo "Database connected successfully.\n\n";

    foreach ($expected as $table => $columns) {
        echo '[' . $table . ']' . "\n";

        $stmt = $pdo->prepare(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table ORDER BY ordinal_position'
        );
        $stmt->execute(['table' => $table]);
        $actual = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!is_array($actual) || $actual === []) {
            echo "Table missing or has no columns.\n\n";
            continue;
        }

        echo 'Columns found: ' . implode(', ', $actual) . "\n";

        $missing = array_values(array_diff($columns, $actual));
        $extra = array_values(array_diff($actual, $columns));

        echo 'Missing expected columns: ' . ($missing === [] ? 'none' : implode(', ', $missing)) . "\n";
        echo 'Extra columns: ' . ($extra === [] ? 'none' : implode(', ', $extra)) . "\n\n";
    }
} catch (Throwable $e) {
    echo 'Schema check failed: ' . $e->getMessage() . "\n";
}
