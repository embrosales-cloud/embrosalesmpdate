CREATE TABLE IF NOT EXISTS support_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('sales','service','spare') NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(80) NOT NULL,
    email VARCHAR(255) DEFAULT NULL,
    machine_type VARCHAR(255) DEFAULT NULL,
    machine_model VARCHAR(255) DEFAULT NULL,
    part_name VARCHAR(255) DEFAULT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) DEFAULT NULL,
    preferred_time VARCHAR(255) DEFAULT NULL,
    urgency VARCHAR(80) DEFAULT NULL,
    images TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY,
    smtp_host VARCHAR(255) DEFAULT NULL,
    smtp_port INT DEFAULT 587,
    smtp_email VARCHAR(255) DEFAULT NULL,
    smtp_password VARCHAR(255) DEFAULT NULL,
    whatsapp_number VARCHAR(80) DEFAULT NULL,
    whatsapp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    email_enabled TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (id, smtp_host, smtp_port, smtp_email, smtp_password, whatsapp_number, whatsapp_enabled, email_enabled)
VALUES (1, 'smtp.gmail.com', 587, '', '', '', 0, 0)
ON DUPLICATE KEY UPDATE id = id;
