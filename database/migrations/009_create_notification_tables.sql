CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    body VARCHAR(255) NOT NULL,
    url VARCHAR(160) NULL,
    dedupe_key VARCHAR(120) NULL,
    created_at DATETIME NOT NULL,
    read_at DATETIME NULL,
    UNIQUE KEY uq_notifications_dedupe (dedupe_key),
    KEY idx_notifications_user (user_id, read_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(60) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_settings (setting_key, setting_value) VALUES
    ('notify_missing_clock_in', '1'),
    ('missing_clock_in_hour', '10'),
    ('notify_open_entry', '1'),
    ('open_entry_hours', '12'),
    ('notification_emails', '1')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
