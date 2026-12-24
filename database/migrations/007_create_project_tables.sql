CREATE TABLE IF NOT EXISTS projects (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    client_name VARCHAR(120) NOT NULL DEFAULT '',
    internal TINYINT(1) NOT NULL DEFAULT 0,
    color CHAR(7) NOT NULL DEFAULT '#FF3D00',
    hourly_rate_cents INT UNSIGNED NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_projects_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_services_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS time_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    minutes SMALLINT UNSIGNED NOT NULL,
    billable TINYINT(1) NOT NULL DEFAULT 1,
    note VARCHAR(500) NOT NULL DEFAULT '',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    updated_by BIGINT UNSIGNED NULL,
    KEY idx_allocations_user_date (user_id, work_date),
    KEY idx_allocations_project_date (project_id, work_date),
    CONSTRAINT fk_allocations_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_allocations_project FOREIGN KEY (project_id) REFERENCES projects (id),
    CONSTRAINT fk_allocations_service FOREIGN KEY (service_id) REFERENCES services (id),
    CONSTRAINT fk_allocations_creator FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_allocations_updater FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD COLUMN IF NOT EXISTS hourly_cost_cents INT UNSIGNED NULL;
