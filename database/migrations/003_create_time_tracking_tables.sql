CREATE TABLE IF NOT EXISTS time_entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    started_at DATETIME NOT NULL,
    ended_at DATETIME NULL,
    break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    break_started_at DATETIME NULL,
    mode VARCHAR(10) NOT NULL,
    source VARCHAR(10) NOT NULL,
    status VARCHAR(20) NOT NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_time_entries_user_date (user_id, work_date),
    KEY idx_time_entries_status (status),
    CONSTRAINT fk_time_entries_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS time_entry_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    entry_id BIGINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED NOT NULL,
    changed_at DATETIME NOT NULL,
    action VARCHAR(30) NOT NULL,
    old_json TEXT NULL,
    new_json TEXT NULL,
    reason TEXT NOT NULL,
    KEY idx_time_entry_audit_entry (entry_id),
    CONSTRAINT fk_time_entry_audit_entry FOREIGN KEY (entry_id) REFERENCES time_entries (id),
    CONSTRAINT fk_time_entry_audit_author FOREIGN KEY (changed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
