CREATE TABLE IF NOT EXISTS absence_types (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    color CHAR(7) NOT NULL,
    day_kind VARCHAR(10) NOT NULL,
    paid TINYINT(1) NOT NULL DEFAULT 1,
    requires_proof TINYINT(1) NOT NULL DEFAULT 0,
    requires_approval TINYINT(1) NOT NULL DEFAULT 1,
    annual_limit_days DECIMAL(5,1) NULL,
    legal_basis TEXT NULL,
    hidden_from_peers TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_absence_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS absences (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type_id BIGINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    start_half_day TINYINT(1) NOT NULL DEFAULT 0,
    end_half_day TINYINT(1) NOT NULL DEFAULT 0,
    days_count DECIMAL(5,1) NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL,
    reason TEXT NULL,
    kinship VARCHAR(40) NULL,
    requested_at DATETIME NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    decided_by BIGINT UNSIGNED NULL,
    decided_at DATETIME NULL,
    decision_note TEXT NULL,
    cancellation_requested_at DATETIME NULL,
    KEY idx_absences_range (start_date, end_date),
    KEY idx_absences_user_status (user_id, status),
    CONSTRAINT fk_absences_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_absences_type FOREIGN KEY (type_id) REFERENCES absence_types (id),
    CONSTRAINT fk_absences_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_absences_decider FOREIGN KEY (decided_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS holidays (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    holiday_date DATE NOT NULL,
    name VARCHAR(120) NOT NULL,
    scope VARCHAR(10) NOT NULL,
    UNIQUE KEY uq_holidays_date_scope (holiday_date, scope)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
