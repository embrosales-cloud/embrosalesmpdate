<?php

declare(strict_types=1);

if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $appConfig = require __DIR__ . '/../config/app.php';
    session_name($appConfig['session_name'] ?? 'embrosales_admin');
    session_start();
}

function app_config(?string $key = null, mixed $default = null): mixed
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/../config/app.php';
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

function admin_config(?string $key = null, mixed $default = null): mixed
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/../config/admin.php';
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

function db_config(?string $key = null, mixed $default = null): mixed
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/../config/database.php';
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function app_base_path(): string
{
    $baseUrl = (string) app_config('base_url', '');
    $path = (string) parse_url($baseUrl, PHP_URL_PATH);
    if ($path === '' || $path === '/') {
        return '';
    }

    return '/' . trim($path, '/');
}

function app_url(string $path = ''): string
{
    if ($path === '') {
        $basePath = app_base_path();
        return $basePath === '' ? '/' : $basePath;
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $basePath = app_base_path();
    return ($basePath === '' ? '' : $basePath) . '/' . ltrim($path, '/');
}

function public_url(string $path = ''): string
{
    return app_url('public/' . ltrim($path, '/'));
}

function admin_url(string $path = ''): string
{
    return app_url('admin/' . ltrim($path, '/'));
}

function storage_url(string $path = ''): string
{
    return app_url('storage/' . ltrim($path, '/'));
}
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function flash_get(string $type): ?string
{
    if (!isset($_SESSION['flash'][$type])) {
        return null;
    }

    $message = $_SESSION['flash'][$type];
    unset($_SESSION['flash'][$type]);
    return $message;
}

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function attempt_admin_login(string $email, string $password): bool
{
    $configuredEmail = (string) admin_config('email', '');
    $passwordHash = (string) admin_config('password_hash', '');
    $plainPassword = (string) admin_config('password', '');

    if ($configuredEmail === '' || ($passwordHash === '' && $plainPassword === '')) {
        return false;
    }

    if (!hash_equals(strtolower($configuredEmail), strtolower(trim($email)))) {
        return false;
    }

    $passwordMatches = false;
    if ($passwordHash !== '') {
        $passwordMatches = password_verify($password, $passwordHash);
    }
    if (!$passwordMatches && $plainPassword !== '') {
        $passwordMatches = hash_equals($plainPassword, $password);
    }

    if (!$passwordMatches) {
        return false;
    }

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_email'] = $configuredEmail;
    return true;
}

function require_admin(): void
{
    if (!admin_is_logged_in()) {
        flash_set('error', 'Please sign in to continue.');
        redirect(admin_url('index.php'));
    }
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        (string) db_config('host', '127.0.0.1'),
        (string) db_config('port', '3306'),
        (string) db_config('database', ''),
        (string) db_config('charset', 'utf8mb4')
    );

    $pdo = new PDO($dsn, (string) db_config('username', 'root'), (string) db_config('password', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    ensure_support_schema($pdo);

    return $pdo;
}

function ensure_support_schema(?PDO $pdo = null): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $pdo ??= db();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type ENUM('sales','service','spare') NOT NULL,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(80) NOT NULL,
            email VARCHAR(255) NOT NULL DEFAULT '',
            machine_type VARCHAR(255) DEFAULT NULL,
            machine_model VARCHAR(255) DEFAULT NULL,
            part_name VARCHAR(255) DEFAULT NULL,
            description TEXT NOT NULL,
            location VARCHAR(255) DEFAULT NULL,
            preferred_time VARCHAR(255) DEFAULT NULL,
            urgency VARCHAR(80) DEFAULT NULL,
            images TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS settings (
            id INT PRIMARY KEY,
            smtp_host VARCHAR(255) DEFAULT NULL,
            smtp_port INT DEFAULT 587,
            smtp_secure VARCHAR(20) DEFAULT 'tls',
            smtp_email VARCHAR(255) DEFAULT NULL,
            smtp_password VARCHAR(255) DEFAULT NULL,
            whatsapp_number VARCHAR(80) DEFAULT NULL,
            whatsapp_enabled TINYINT(1) NOT NULL DEFAULT 0,
            email_enabled TINYINT(1) NOT NULL DEFAULT 0,
            sales_email_1 VARCHAR(255) DEFAULT NULL,
            sales_email_2 VARCHAR(255) DEFAULT NULL,
            service_email_1 VARCHAR(255) DEFAULT NULL,
            service_email_2 VARCHAR(255) DEFAULT NULL,
            spare_email_1 VARCHAR(255) DEFAULT NULL,
            spare_email_2 VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    support_add_settings_column_if_missing($pdo, 'smtp_secure', "VARCHAR(20) DEFAULT 'tls'");
    support_add_settings_column_if_missing($pdo, 'sales_email_1', 'VARCHAR(255) DEFAULT NULL');
    support_add_settings_column_if_missing($pdo, 'sales_email_2', 'VARCHAR(255) DEFAULT NULL');
    support_add_settings_column_if_missing($pdo, 'service_email_1', 'VARCHAR(255) DEFAULT NULL');
    support_add_settings_column_if_missing($pdo, 'service_email_2', 'VARCHAR(255) DEFAULT NULL');
    support_add_settings_column_if_missing($pdo, 'spare_email_1', 'VARCHAR(255) DEFAULT NULL');
    support_add_settings_column_if_missing($pdo, 'spare_email_2', 'VARCHAR(255) DEFAULT NULL');
    $defaults = support_settings_defaults();

    $stmt = $pdo->prepare(
        'INSERT INTO settings (id, smtp_host, smtp_port, smtp_secure, smtp_email, smtp_password, whatsapp_number, whatsapp_enabled, email_enabled, sales_email_1, sales_email_2, service_email_1, service_email_2, spare_email_1, spare_email_2)
         VALUES (1, :smtp_host, :smtp_port, :smtp_secure, :smtp_email, :smtp_password, :whatsapp_number, :whatsapp_enabled, :email_enabled, :sales_email_1, :sales_email_2, :service_email_1, :service_email_2, :spare_email_1, :spare_email_2)
         ON DUPLICATE KEY UPDATE id = id'
    );
    $stmt->execute($defaults);

    $done = true;
}


function support_add_settings_column_if_missing(PDO $pdo, string $column, string $definition): void
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = \"settings\" AND column_name = :column");
    $stmt->execute(['column' => $column]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }
    $pdo->exec(sprintf('ALTER TABLE settings ADD COLUMN %s %s', $column, $definition));
}
function support_settings_defaults(): array
{
    return [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_secure' => 'tls',
        'smtp_email' => (string) app_config('support_email', ''),
        'smtp_password' => '',
        'whatsapp_number' => '',
        'whatsapp_enabled' => 0,
        'email_enabled' => 0,
        'sales_email_1' => '',
        'sales_email_2' => '',
        'service_email_1' => '',
        'service_email_2' => '',
        'spare_email_1' => '',
        'spare_email_2' => '',
    ];
}

function support_settings(): array
{
    $settings = support_settings_defaults();
    $row = db()->query('SELECT * FROM settings WHERE id = 1 LIMIT 1')->fetch();
    if (!is_array($row)) {
        return $settings;
    }

    return array_merge($settings, $row, [
        'smtp_port' => (int) ($row['smtp_port'] ?? $settings['smtp_port']),
        'smtp_secure' => in_array(($row['smtp_secure'] ?? ''), ['tls', 'ssl', 'none'], true) ? (string) $row['smtp_secure'] : $settings['smtp_secure'],
        'whatsapp_enabled' => !empty($row['whatsapp_enabled']) ? 1 : 0,
        'email_enabled' => !empty($row['email_enabled']) ? 1 : 0,
        'sales_email_1' => trim((string) ($row['sales_email_1'] ?? '')),
        'sales_email_2' => trim((string) ($row['sales_email_2'] ?? '')),
        'service_email_1' => trim((string) ($row['service_email_1'] ?? '')),
        'service_email_2' => trim((string) ($row['service_email_2'] ?? '')),
        'spare_email_1' => trim((string) ($row['spare_email_1'] ?? '')),
        'spare_email_2' => trim((string) ($row['spare_email_2'] ?? '')),
    ]);
}

function save_support_settings(array $input): void
{
    $settings = [
        'smtp_host' => trim((string) ($input['smtp_host'] ?? 'smtp.gmail.com')),
        'smtp_port' => max(1, (int) ($input['smtp_port'] ?? 587)),
        'smtp_secure' => in_array(($input['smtp_secure'] ?? ''), ['tls', 'ssl', 'none'], true) ? (string) $input['smtp_secure'] : 'tls',
        'smtp_email' => trim((string) ($input['smtp_email'] ?? '')),
        'smtp_password' => trim((string) ($input['smtp_password'] ?? '')),
        'whatsapp_number' => preg_replace('/\\D+/', '', (string) ($input['whatsapp_number'] ?? '')) ?? '',
        'whatsapp_enabled' => !empty($input['whatsapp_enabled']) ? 1 : 0,
        'email_enabled' => !empty($input['email_enabled']) ? 1 : 0,
        'sales_email_1' => filter_var(trim((string) ($input['sales_email_1'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'sales_email_2' => filter_var(trim((string) ($input['sales_email_2'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'service_email_1' => filter_var(trim((string) ($input['service_email_1'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'service_email_2' => filter_var(trim((string) ($input['service_email_2'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'spare_email_1' => filter_var(trim((string) ($input['spare_email_1'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'spare_email_2' => filter_var(trim((string) ($input['spare_email_2'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
    ];

    $stmt = db()->prepare(
        'UPDATE settings SET smtp_host = :smtp_host, smtp_port = :smtp_port, smtp_secure = :smtp_secure, smtp_email = :smtp_email, smtp_password = :smtp_password,
         whatsapp_number = :whatsapp_number, whatsapp_enabled = :whatsapp_enabled, email_enabled = :email_enabled,
         sales_email_1 = :sales_email_1, sales_email_2 = :sales_email_2, service_email_1 = :service_email_1, service_email_2 = :service_email_2,
         spare_email_1 = :spare_email_1, spare_email_2 = :spare_email_2 WHERE id = 1'
    );
    $stmt->execute($settings);
}

function support_request_types(): array
{
    return [
        'sales' => 'Sales',
        'service' => 'Service',
        'spare' => 'Spare Parts',
    ];
}

function support_normalize_type(string $value): string
{
    $value = strtolower(trim($value));
    return match ($value) {
        'sales' => 'sales',
        'service' => 'service',
        'spare', 'spare_parts', 'parts', 'spare parts' => 'spare',
        default => '',
    };
}

function support_type_label(string $type): string
{
    return support_request_types()[$type] ?? ucfirst($type);
}

function support_upload_public_dir(): string
{
    $dir = __DIR__ . '/../public/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function support_handle_uploads(?array $files): array
{
    $paths = [];
    $errors = [];
    if ($files === null || !isset($files['name']) || !is_array($files['name'])) {
        return ['paths' => $paths, 'errors' => $errors];
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $maxSize = 5 * 1024 * 1024;
    foreach ($files['name'] as $index => $name) {
        $original = trim((string) $name);
        $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE || $original === '') {
            continue;
        }
        if ($error !== UPLOAD_ERR_OK) {
            $errors[] = 'One of the uploaded files could not be processed.';
            continue;
        }
        $size = (int) ($files['size'][$index] ?? 0);
        if ($size > $maxSize) {
            $errors[] = $original . ' exceeds the 5MB limit.';
            continue;
        }
        $ext = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = $original . ' must be a jpg, jpeg, png, or webp file.';
            continue;
        }
        $tmpName = (string) ($files['tmp_name'][$index] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $errors[] = $original . ' is not a valid uploaded file.';
            continue;
        }
        $newName = time() . '_' . random_int(1000, 9999) . '.' . $ext;
        $target = support_upload_public_dir() . DIRECTORY_SEPARATOR . $newName;
        if (!move_uploaded_file($tmpName, $target)) {
            $errors[] = 'Failed to save ' . $original . '.';
            continue;
        }
        $paths[] = public_url('uploads/' . rawurlencode($newName));
    }

    return ['paths' => $paths, 'errors' => $errors];
}

function support_validate_submission(string $type, array $post): array
{
    $errors = [];
    $clean = [];
    foreach ($post as $key => $value) {
        if (is_scalar($value)) {
            $clean[$key] = trim((string) $value);
        }
    }

    if ($type === '') {
        $errors[] = 'Request type is invalid.';
        return ['errors' => $errors, 'data' => $clean];
    }

    $required = match ($type) {
        'sales' => ['name', 'phone', 'email', 'machine_type'],
        'service' => ['name', 'phone', 'email', 'machine_model', 'issue_description', 'location', 'preferred_time'],
        'spare' => ['name', 'phone', 'email', 'machine_model', 'part_name'],
        default => [],
    };

    foreach ($required as $field) {
        if (($clean[$field] ?? '') === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }

    if (($clean['email'] ?? '') !== '' && filter_var($clean['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (($clean['urgency'] ?? '') !== '' && !in_array($clean['urgency'], ['Low', 'Medium', 'Urgent'], true)) {
        $errors[] = 'Urgency must be Low, Medium, or Urgent.';
    }

    if (($clean['machine_type'] ?? '') !== '' && !in_array($clean['machine_type'], ['SWF', 'Sunstar'], true)) {
        $errors[] = 'Machine type must be SWF or Sunstar.';
    }

    return ['errors' => $errors, 'data' => $clean];
}

function support_prepare_request_record(string $type, array $data, array $images): array
{
    return [
        'type' => $type,
        'name' => $data['name'] ?? '',
        'phone' => $data['phone'] ?? '',
        'email' => $data['email'] ?? null,
        'machine_type' => $data['machine_type'] ?? null,
        'machine_model' => $data['machine_model'] ?? null,
        'part_name' => $data['part_name'] ?? null,
        'description' => $type === 'sales' ? (string) ($data['requirement'] ?? '') : ($type === 'service' ? (string) ($data['issue_description'] ?? '') : (string) ($data['description'] ?? '')),
        'location' => $data['location'] ?? null,
        'preferred_time' => $data['preferred_time'] ?? null,
        'urgency' => $data['urgency'] ?? null,
        'images' => json_encode(array_values($images), JSON_UNESCAPED_SLASHES),
    ];
}

function support_insert_request(array $record): array
{
    $stmt = db()->prepare(
        'INSERT INTO support_requests (type, name, phone, email, machine_type, machine_model, part_name, description, location, preferred_time, urgency, images)
         VALUES (:type, :name, :phone, :email, :machine_type, :machine_model, :part_name, :description, :location, :preferred_time, :urgency, :images)'
    );
    $stmt->execute($record);

    $id = (int) db()->lastInsertId();
    $row = support_find_request($id);
    if ($row === null) {
        throw new RuntimeException('Could not load saved support request.');
    }

    return $row;
}

function support_parse_images(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }
    $decoded = json_decode($json, true);
    return is_array($decoded) ? array_values(array_filter($decoded, static fn($item): bool => is_string($item) && $item !== '')) : [];
}

function support_find_request(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM support_requests WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    $row['images_list'] = support_parse_images((string) ($row['images'] ?? ''));
    return $row;
}

function support_fetch_requests(?string $type = null): array
{
    if ($type !== null && $type !== '') {
        $stmt = db()->prepare('SELECT * FROM support_requests WHERE type = :type ORDER BY created_at DESC, id DESC');
        $stmt->execute(['type' => $type]);
        $rows = $stmt->fetchAll();
    } else {
        $rows = db()->query('SELECT * FROM support_requests ORDER BY created_at DESC, id DESC')->fetchAll();
    }

    foreach ($rows as &$row) {
        $row['images_list'] = support_parse_images((string) ($row['images'] ?? ''));
    }
    unset($row);

    return $rows;
}

function support_delete_request(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    $request = support_find_request($id);
    if ($request === null) {
        return false;
    }

    foreach (($request['images_list'] ?? []) as $imageUrl) {
        $path = parse_url((string) $imageUrl, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            continue;
        }

        $publicPrefix = app_url('public/');
        if (str_starts_with($path, $publicPrefix)) {
            $relative = ltrim(substr($path, strlen($publicPrefix)), '/');
            $fullPath = __DIR__ . '/../public/' . $relative;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    $stmt = db()->prepare('DELETE FROM support_requests WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0;
}

function support_build_message(array $request): string
{
    return trim(
        "New Request - EMBRO SALES\n\n" .
        'Type: ' . support_type_label((string) ($request['type'] ?? '')) . "\n\n" .
        'Name: ' . (string) ($request['name'] ?? '') . "\n" .
        'Phone: ' . (string) ($request['phone'] ?? '') . "\n" .
        'Email: ' . (string) ($request['email'] ?? '') . "\n\n" .
        'Machine Type: ' . (string) ($request['machine_type'] ?? '') . "\n" .
        'Machine Model: ' . (string) ($request['machine_model'] ?? '') . "\n\n" .
        'Part Name: ' . (string) ($request['part_name'] ?? '') . "\n\n" .
        "Description:\n" . (string) ($request['description'] ?? '') . "\n\n" .
        'Location: ' . (string) ($request['location'] ?? '') . "\n" .
        'Preferred Time: ' . (string) ($request['preferred_time'] ?? '') . "\n" .
        'Urgency: ' . (string) ($request['urgency'] ?? '') . "\n\n" .
        'Date: ' . (string) ($request['created_at'] ?? '')
    );
}

function support_generate_whatsapp_url(array $request, array $settings): ?string
{
    if (empty($settings['whatsapp_enabled'])) {
        return null;
    }
    $number = preg_replace('/\D+/', '', (string) ($settings['whatsapp_number'] ?? '')) ?? '';
    if ($number === '') {
        return null;
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode(support_build_message($request));
}

function support_recipient_emails(string $type, array $settings): array
{
    $keys = match ($type) {
        'sales' => ['sales_email_1', 'sales_email_2'],
        'service' => ['service_email_1', 'service_email_2'],
        'spare' => ['spare_email_1', 'spare_email_2'],
        default => [],
    };

    $emails = [];
    foreach ($keys as $key) {
        $email = trim((string) ($settings[$key] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emails[] = $email;
        }
    }

    return array_values(array_unique($emails));
}

function support_send_email(array $request, array $settings): array
{
    if (empty($settings['email_enabled'])) {
        return ['sent' => false, 'error' => null];
    }

    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return ['sent' => false, 'error' => 'PHPMailer is not installed in this workspace.'];
    }

    $smtpEmail = trim((string) ($settings['smtp_email'] ?? ''));
    $smtpPassword = (string) ($settings['smtp_password'] ?? '');
    $recipients = support_recipient_emails((string) ($request['type'] ?? ''), $settings);
    if ($recipients === []) {
        return ['sent' => false, 'error' => 'No recipient emails are configured for ' . support_type_label((string) ($request['type'] ?? 'request')) . '.'];
    }
    if ($smtpEmail === '' || $smtpPassword === '') {
        return support_send_via_mail($request, $recipients, $smtpEmail);
    }
    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) ($settings['smtp_host'] ?? 'smtp.gmail.com');
        $mail->Port = (int) ($settings['smtp_port'] ?? 587);
        $mail->Timeout = 15;
        $mail->SMTPAuth = true;
        $secureMode = (string) ($settings['smtp_secure'] ?? 'tls');
        $mail->SMTPSecure = match ($secureMode) {
            'ssl' => \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS,
            'none' => '',
            default => \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
        };
        $mail->Username = $smtpEmail;
        $mail->Password = $smtpPassword;
        $mail->setFrom($smtpEmail, 'Embro Sales Support');
        foreach ($recipients as $recipient) {
            $mail->addAddress($recipient);
        }
        $mail->Subject = 'New ' . support_type_label((string) ($request['type'] ?? '')) . ' Request - EMBRO SALES';
        $mail->Body = support_build_message($request);
        $mail->AltBody = $mail->Body;
        foreach (($request['images_list'] ?? []) as $imagePath) {
            $fullPath = __DIR__ . '/../public/' . ltrim(str_replace(public_url('') . '/', '', (string) $imagePath), '/');
            if (is_file($fullPath)) {
                $mail->addAttachment($fullPath);
            }
        }
        $mail->send();
        support_log_email_event('smtp_success', [
            'type' => (string) ($request['type'] ?? ''),
            'to' => $recipients,
            'transport' => 'smtp',
        ]);
        return ['sent' => true, 'error' => null];
    } catch (Throwable $throwable) {
        support_log_email_event('smtp_failure', [
            'type' => (string) ($request['type'] ?? ''),
            'to' => $recipients,
            'transport' => 'smtp',
            'error' => $throwable->getMessage(),
        ]);
        $fallback = support_send_via_mail($request, $recipients, $smtpEmail);
        if ($fallback['sent']) {
            return ['sent' => true, 'error' => null];
        }
        return ['sent' => false, 'error' => $throwable->getMessage()];
    }
}

function support_send_via_mail(array $request, array $recipients, string $fromEmail = ''): array
{
    $to = implode(',', $recipients);
    if ($to === '') {
        return ['sent' => false, 'error' => 'No recipient emails are configured.'];
    }

    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $fromEmail = (string) app_config('support_email', 'vikram@embrosales.in');
    }

    $subject = 'New ' . support_type_label((string) ($request['type'] ?? '')) . ' Request - EMBRO SALES';
    $message = support_build_message($request);
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    if ($fromEmail !== '' && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'From: Embro Sales Support <' . $fromEmail . '>';
        $headers[] = 'Reply-To: ' . $fromEmail;
    }

    $sent = @mail($to, $subject, $message, implode("\r\n", $headers));
    support_log_email_event($sent ? 'mail_success' : 'mail_failure', [
        'type' => (string) ($request['type'] ?? ''),
        'to' => $recipients,
        'transport' => 'mail',
        'from' => $fromEmail,
    ]);
    return $sent
        ? ['sent' => true, 'error' => null]
        : ['sent' => false, 'error' => 'SMTP failed and PHP mail() could not send the message.'];
}

function support_log_email_event(string $event, array $context = []): void
{
    $logPath = __DIR__ . '/../storage/email.log';
    $payload = [
        'time' => date('c'),
        'event' => $event,
        'context' => $context,
    ];
    @file_put_contents($logPath, json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
}

function support_send_confirmation_email(array $request, array $settings): void
{
    $customerEmail = trim((string) ($request['email'] ?? ''));
    if ($customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        return; // No valid customer email — skip silently
    }

    $name        = (string) ($request['name'] ?? 'Customer');
    $typeLabel   = support_type_label((string) ($request['type'] ?? 'request'));
    $requestId   = (int) ($request['id'] ?? 0);
    $smtpEmail   = trim((string) ($settings['smtp_email'] ?? ''));
    $smtpPassword = (string) ($settings['smtp_password'] ?? '');

    $subject = 'Your ' . $typeLabel . ' Request Has Been Received - Embro Sales';
    $body    =
        "Dear " . $name . ",

" .
        "Thank you for contacting Embro Sales & Service. We have received your " . strtolower($typeLabel) . " request" .
        ($requestId > 0 ? " (Ref #" . $requestId . ")" : "") . " and our team will get back to you shortly.

" .
        "Here is a copy of what you submitted:
" .
        "---------------------------------------------
" .
        support_build_message($request) .
        "
---------------------------------------------

" .
        "If you have any questions in the meantime, feel free to reply to this email or call us directly.

" .
        "Regards,
Embro Sales & Service
vikram@embrosales.in
+91 98101 88050";

    if ($smtpEmail !== '' && $smtpPassword !== '' && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = (string) ($settings['smtp_host'] ?? 'smtp.gmail.com');
            $mail->Port       = (int) ($settings['smtp_port'] ?? 587);
            $mail->Timeout    = 15;
            $mail->SMTPAuth   = true;
            $secureMode = (string) ($settings['smtp_secure'] ?? 'tls');
            $mail->SMTPSecure = match ($secureMode) {
                'ssl'  => \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS,
                'none' => '',
                default => \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
            };
            $mail->Username = $smtpEmail;
            $mail->Password = $smtpPassword;
            $mail->setFrom($smtpEmail, 'Embro Sales Support');
            $mail->addAddress($customerEmail, $name);
            $mail->Subject  = $subject;
            $mail->Body     = $body;
            $mail->AltBody  = $body;
            $mail->send();
            support_log_email_event('confirmation_smtp_success', ['to' => $customerEmail]);
        } catch (Throwable $throwable) {
            support_log_email_event('confirmation_smtp_failure', ['to' => $customerEmail, 'error' => $throwable->getMessage()]);
            // Fallback to mail()
            @mail($customerEmail, $subject, $body, 'From: Embro Sales Support <' . $smtpEmail . '>');
        }
    } else {
        // No SMTP configured — try PHP mail()
        $fromEmail = $smtpEmail !== '' ? $smtpEmail : (string) app_config('support_email', 'vikram@embrosales.in');
        $headers = implode("
", [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: Embro Sales Support <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
        ]);
        @mail($customerEmail, $subject, $body, $headers);
    }
}

function social_settings_path(): string
{
    return __DIR__ . '/../config/social_links.php';
}

function social_settings(): array
{
    $defaults = [
        'youtube' => '',
        'facebook' => '',
        'instagram' => '',
    ];

    $path = social_settings_path();
    if (!is_file($path)) {
        return $defaults;
    }

    $settings = require $path;
    if (!is_array($settings)) {
        return $defaults;
    }

    return array_merge($defaults, $settings);
}

function save_social_settings(array $settings): void
{
    $payload = [
        'youtube' => trim((string) ($settings['youtube'] ?? '')),
        'facebook' => trim((string) ($settings['facebook'] ?? '')),
        'instagram' => trim((string) ($settings['instagram'] ?? '')),
    ];

    $export = var_export($payload, true);
    $php = "<?php\n\nreturn " . $export . ";\n";
    file_put_contents(social_settings_path(), $php);
}

function cms_pages_path(): string
{
    return __DIR__ . '/../config/cms_pages.php';
}

function cms_pages(): array
{
    $pages = require cms_pages_path();
    if (!is_array($pages)) {
        return [];
    }

    usort($pages, static fn(array $a, array $b): int => (($a['sort_order'] ?? $a['id']) <=> ($b['sort_order'] ?? $b['id'])) ?: (($a['id'] ?? 0) <=> ($b['id'] ?? 0)));

    foreach ($pages as &$page) {
        $page['sections'] = $page['sections'] ?? [];
        usort($page['sections'], static fn(array $a, array $b): int => (($a['sort_order'] ?? $a['id']) <=> ($b['sort_order'] ?? $b['id'])) ?: (($a['id'] ?? 0) <=> ($b['id'] ?? 0)));
    }
    unset($page);

    return $pages;
}

function save_cms_pages(array $pages): void
{
    $export = var_export(array_values($pages), true);
    $php = "<?php\n\nreturn " . $export . ";\n";
    file_put_contents(cms_pages_path(), $php);
}

function cms_find_page(string $slug, bool $activeOnly = false): ?array
{
    foreach (cms_pages() as $page) {
        if (($page['slug'] ?? '') !== $slug) {
            continue;
        }
        if ($activeOnly && empty($page['is_active'])) {
            return null;
        }
        return $page;
    }
    return null;
}

function cms_page_url(string $slug): string
{
    return public_url('contact.php?page=' . rawurlencode($slug));
}

function cms_asset_url(string $path = ''): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    if (str_starts_with($path, '/public/')) {
        return app_url(ltrim($path, '/'));
    }

    if (str_starts_with($path, '/storage/')) {
        return app_url(ltrim($path, '/'));
    }

    return public_url(ltrim($path, '/'));
}

function cms_next_page_id(array $pages): int
{
    $ids = array_map(static fn(array $page): int => (int) ($page['id'] ?? 0), $pages);
    return $ids ? max($ids) + 1 : 1;
}

function cms_next_section_id(array $pages): int
{
    $max = 0;
    foreach ($pages as $page) {
        foreach (($page['sections'] ?? []) as $section) {
            $max = max($max, (int) ($section['id'] ?? 0));
        }
    }
    return $max + 1;
}

function cms_render_content(string $html, array $context = []): string
{
    $replacements = [
        '{{EMAIL}}' => (string) ($context['email'] ?? ''),
        '{{PHONE}}' => (string) ($context['phone'] ?? ''),
        '{{WHATSAPP}}' => (string) ($context['whatsAppDigits'] ?? ''),
        '{{RFQ_SUCCESS_NOTICE}}' => !empty($context['rfqSuccess']) ? '<div class="notice">Your request has been received. We will contact you shortly.</div>' : '',
        '{{MACHINES_GRID}}' => (string) ($context['machinesGrid'] ?? ''),
    ];

    $html = strtr($html, $replacements);
    return preg_replace_callback('/\{\{PAGE_URL:([a-z0-9_-]+)\}\}/i', static fn(array $matches): string => cms_page_url($matches[1]), $html) ?? $html;
}

function cms_textarea_to_lines(string $text): array
{
    $lines = preg_split('/\R/', $text) ?: [];
    return array_values(array_filter(array_map(static fn(string $line): string => trim($line), $lines), static fn(string $line): bool => $line !== ''));
}

function cms_lines_to_textarea(array $lines): string
{
    return implode(PHP_EOL, array_map(static fn($line): string => trim((string) $line), $lines));
}

function save_uploaded_file(string $fieldName, string $currentValue = ''): string
{
    if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
        return $currentValue;
    }

    $file = $_FILES[$fieldName];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $currentValue;
    }
    if ($error !== UPLOAD_ERR_OK) {
        return $currentValue;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return $currentValue;
    }

    $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif', 'jfif'], true)) {
        return $currentValue;
    }

    $directory = __DIR__ . '/../storage/uploads';
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }

    $newName = time() . '_' . random_int(1000, 9999) . '.' . $ext;
    $target = $directory . '/' . $newName;
    if (!move_uploaded_file($tmpName, $target)) {
        return $currentValue;
    }

    return storage_url('uploads/' . rawurlencode($newName));
}

function render_admin_header(string $title): void
{
    $success = flash_get('success');
    $error = flash_get('error');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | <?= e((string) app_config('name', 'Admin')) ?></title>
    <style>
        :root { --navy:#0b2b57; --navy-deep:#071c39; --gold:#f3a533; --text:#18304f; --muted:#5f7086; --line:rgba(11,43,87,.12); --bg:#f4f8fc; --card:#ffffff; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:"Segoe UI", Arial, sans-serif; color:var(--text); background:var(--bg); }
        a { color:inherit; text-decoration:none; }
        .admin-shell { min-height:100vh; display:flex; flex-direction:column; }
        .admin-top { background:linear-gradient(180deg,var(--navy),var(--navy-deep)); color:#fff; }
        .admin-top-inner { width:min(1180px, calc(100% - 32px)); margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 0; }
        .admin-brand strong { display:block; font-size:20px; }
        .admin-brand span { display:block; color:#c7d7f1; font-size:13px; margin-top:4px; }
        .admin-nav { display:flex; gap:12px; flex-wrap:wrap; align-items:center; }
        .admin-nav a { padding:10px 14px; border-radius:999px; background:rgba(255,255,255,.08); }
        .admin-nav a.primary { background:linear-gradient(135deg,var(--gold),#f08f18); color:#fff; }
        .container { width:min(1180px, calc(100% - 32px)); margin:0 auto; }
        .section { padding:28px 0 44px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:24px; padding:24px; box-shadow:0 18px 44px rgba(7,28,57,.08); }
        .notice { padding:14px 16px; border-radius:16px; margin:0 0 18px; font-weight:700; }
        .notice.success { background:#e9f8ee; color:#1f6d3b; }
        .notice.error { background:#fdecec; color:#a12626; }
        .stats-grid, .admin-panel-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; }
        .stats-grid { margin-bottom:20px; }
        .feature-card { background:#fff; border:1px solid var(--line); border-radius:22px; padding:22px; }
        .feature-card h3 { margin:0; font-size:34px; color:var(--navy); }
        .feature-card p { margin:8px 0 0; color:var(--muted); }
        .stack-actions { display:flex; gap:12px; flex-wrap:wrap; margin-top:16px; }
        .btn { display:inline-flex; align-items:center; justify-content:center; min-height:42px; padding:0 16px; border-radius:999px; border:1px solid rgba(11,43,87,.12); font-weight:700; background:#fff; }
        .btn-primary { background:linear-gradient(135deg,var(--gold),#f08f18); color:#fff; border-color:transparent; }
        .btn-secondary { background:#eff5fc; color:var(--navy); }
        .btn-danger { background:#fff2f2; color:#a12626; }
        .list-row { display:flex; justify-content:space-between; gap:12px; padding:14px 0; border-bottom:1px solid var(--line); }
        .list-row:last-child { border-bottom:none; }
        .form-card { display:grid; gap:14px; }
        .admin-grid { display:grid; grid-template-columns:340px minmax(0,1fr); gap:20px; align-items:start; }
        .section-list { display:grid; gap:16px; }
        .section-item { border:1px solid var(--line); border-radius:18px; padding:18px; background:#fff; }
        .meta { color:var(--muted); font-size:14px; }
        label { display:grid; gap:8px; font-weight:700; color:var(--navy); }
        input, textarea, select { width:100%; padding:12px 14px; border:1px solid var(--line); border-radius:14px; font:inherit; }
        textarea.code { min-height:320px; font-family:Consolas, monospace; font-size:14px; }
        .helper { margin:0; color:var(--muted); font-size:14px; }
        .eyebrow { margin:0; color:#7a8ca3; font-size:12px; letter-spacing:.12em; text-transform:uppercase; font-weight:800; }
        .page-chip-row { display:flex; gap:10px; flex-wrap:wrap; }
        .page-chip { padding:8px 12px; border-radius:999px; background:#eef4fb; }
        .page-chip.active { background:#0b2b57; color:#fff; }
        .two-col { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .table-wrap { overflow:auto; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:12px 10px; border-bottom:1px solid var(--line); vertical-align:top; }
        th { color:var(--navy); font-size:13px; text-transform:uppercase; letter-spacing:.08em; }
        .thumb-row { display:flex; gap:10px; flex-wrap:wrap; }
        .thumb-row img { width:96px; height:96px; object-fit:cover; border-radius:14px; border:1px solid var(--line); }
        @media (max-width: 920px) { .stats-grid, .admin-panel-grid, .admin-grid, .two-col { grid-template-columns:1fr; } .admin-top-inner { flex-direction:column; align-items:flex-start; } }
    </style>
</head>
<body>
<div class="admin-shell">
    <header class="admin-top">
        <div class="admin-top-inner">
            <div class="admin-brand">
                <strong><?= e((string) app_config('name', 'Embro Sales & Service')) ?></strong>
                <span>Content Admin</span>
            </div>
            <nav class="admin-nav">
                <?php if (admin_is_logged_in()): ?>
                    <a href="<?= e(public_url('contact.php?page=home')) ?>" target="_blank" rel="noreferrer">View Website</a>
                    <a href="<?= e(admin_url('dashboard.php')) ?>">Dashboard</a>
                    <a href="<?= e(admin_url('pages.php')) ?>">Pages</a>
                    <a href="<?= e(admin_url('sections.php')) ?>">Sections</a>
                    <a href="<?= e(admin_url('requests.php')) ?>">Requests</a>
                    <a href="<?= e(admin_url('settings.php')) ?>">Settings</a>
                    <a href="<?= e(admin_url('social-links.php')) ?>">Social Links</a>
                    <a href="<?= e(admin_url('logout.php')) ?>">Log out</a>
                <?php else: ?>
                    <a class="primary" href="<?= e(admin_url('index.php')) ?>">Sign in</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <div class="container section">
        <?php if ($success): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
<?php
}

function render_admin_footer(): void
{
    ?>
    </div>
</div>
</body>
</html>
<?php
}

require_once __DIR__ . '/cms_builder.php';
require_once __DIR__ . '/cms_builder_forms.php';
