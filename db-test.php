<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');

try {
    $pdo = db();
    echo "Database connected successfully.\n";

    $tables = ['support_requests', 'settings'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table'
        );
        $stmt->execute(['table' => $table]);
        $exists = (int) $stmt->fetchColumn() > 0;
        echo $table . ': ' . ($exists ? 'present' : 'missing') . "\n";
    }
} catch (Throwable $e) {
    echo 'Database connection failed: ' . $e->getMessage() . "\n";
}
