CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    company VARCHAR(160) NULL,
    subject VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    ip_address_hash CHAR(64) NULL,
    user_agent_hash CHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_messages_created_at (created_at),
    KEY idx_contact_messages_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    company_name VARCHAR(160) NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    email_verified_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_status (status),
    KEY idx_users_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    role VARCHAR(40) NOT NULL DEFAULT 'owner',
    status VARCHAR(40) NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email),
    KEY idx_admins_status (status),
    KEY idx_admins_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(80) NOT NULL,
    name VARCHAR(160) NOT NULL,
    description TEXT NULL,
    price_min_usd DECIMAL(10,2) NULL,
    price_max_usd DECIMAL(10,2) NULL,
    billing_type VARCHAR(40) NOT NULL DEFAULT 'manual',
    target_limit INT UNSIGNED NULL,
    device_limit INT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plans_code (code),
    KEY idx_plans_is_active (is_active),
    KEY idx_plans_sort_order (sort_order),
    KEY idx_plans_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    plan_id BIGINT UNSIGNED NULL,
    customer_email VARCHAR(190) NOT NULL,
    customer_name VARCHAR(160) NULL,
    amount_usd DECIMAL(10,2) NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    payment_provider VARCHAR(80) NULL,
    payment_reference VARCHAR(190) NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user_id (user_id),
    KEY idx_orders_plan_id (plan_id),
    KEY idx_orders_customer_email (customer_email),
    KEY idx_orders_status (status),
    KEY idx_orders_created_at (created_at),
    CONSTRAINT fk_orders_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_plan_id FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pilot_review_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    plan_id BIGINT UNSIGNED NULL,
    order_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(160) NOT NULL,
    company_name VARCHAR(160) NULL,
    email VARCHAR(190) NOT NULL,
    target_url VARCHAR(255) NOT NULL,
    scope_notes TEXT NULL,
    auth_bola_notes TEXT NULL,
    business_logic_notes TEXT NULL,
    preferred_contact_method VARCHAR(80) NULL,
    authorization_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    scope_consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    status VARCHAR(40) NOT NULL DEFAULT 'manual_review',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pilot_review_requests_user_id (user_id),
    KEY idx_pilot_review_requests_plan_id (plan_id),
    KEY idx_pilot_review_requests_order_id (order_id),
    KEY idx_pilot_review_requests_email (email),
    KEY idx_pilot_review_requests_status (status),
    KEY idx_pilot_review_requests_created_at (created_at),
    CONSTRAINT fk_pilot_review_requests_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_pilot_review_requests_plan_id FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL,
    CONSTRAINT fk_pilot_review_requests_order_id FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licenses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    order_id BIGINT UNSIGNED NULL,
    plan_id BIGINT UNSIGNED NULL,
    license_key_hash CHAR(64) NOT NULL,
    license_key_prefix VARCHAR(24) NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'active',
    device_limit INT UNSIGNED NOT NULL DEFAULT 1,
    activation_count INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_licenses_license_key_hash (license_key_hash),
    KEY idx_licenses_user_id (user_id),
    KEY idx_licenses_order_id (order_id),
    KEY idx_licenses_plan_id (plan_id),
    KEY idx_licenses_status (status),
    KEY idx_licenses_created_at (created_at),
    CONSTRAINT fk_licenses_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_licenses_order_id FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL,
    CONSTRAINT fk_licenses_plan_id FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS license_activations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    license_id BIGINT UNSIGNED NOT NULL,
    device_fingerprint_hash CHAR(64) NOT NULL,
    device_label VARCHAR(160) NULL,
    activated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME NULL,
    deactivated_at DATETIME NULL,
    reset_at DATETIME NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'active',
    metadata_json LONGTEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_license_activations_device (license_id, device_fingerprint_hash),
    KEY idx_license_activations_license_id (license_id),
    KEY idx_license_activations_device_hash (device_fingerprint_hash),
    KEY idx_license_activations_status (status),
    KEY idx_license_activations_activated_at (activated_at),
    CONSTRAINT fk_license_activations_license_id FOREIGN KEY (license_id) REFERENCES licenses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action VARCHAR(120) NOT NULL,
    event VARCHAR(120) NULL,
    actor_type VARCHAR(40) NULL,
    actor_id BIGINT UNSIGNED NULL,
    actor_identifier VARCHAR(190) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    ip_address_hash CHAR(64) NULL,
    user_agent_hash CHAR(64) NULL,
    context_json LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_logs_action (action),
    KEY idx_audit_logs_event (event),
    KEY idx_audit_logs_actor (actor_type, actor_id),
    KEY idx_audit_logs_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    rate_key CHAR(64) NOT NULL,
    action VARCHAR(100) NOT NULL,
    identifier_hash CHAR(64) NOT NULL,
    ip_address_hash CHAR(64) NULL,
    user_agent_hash CHAR(64) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_rate_limits_lookup (rate_key, action, attempted_at),
    KEY idx_rate_limits_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_pages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    meta_title VARCHAR(255) NULL,
    meta_description TEXT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_pages_slug (slug),
    KEY idx_site_pages_published (is_published),
    KEY idx_site_pages_sort_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_sections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    page_id BIGINT UNSIGNED NOT NULL,
    section_key VARCHAR(120) NOT NULL,
    section_type VARCHAR(80) NOT NULL,
    title VARCHAR(255) NULL,
    subtitle TEXT NULL,
    eyebrow VARCHAR(255) NULL,
    body MEDIUMTEXT NULL,
    highlight_text VARCHAR(255) NULL,
    image_path VARCHAR(500) NULL,
    background_image VARCHAR(500) NULL,
    button_primary_text VARCHAR(255) NULL,
    button_primary_url VARCHAR(500) NULL,
    button_secondary_text VARCHAR(255) NULL,
    button_secondary_url VARCHAR(500) NULL,
    content_json MEDIUMTEXT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_sections_page_key (page_id, section_key),
    KEY idx_site_sections_page_id (page_id),
    KEY idx_site_sections_section_key (section_key),
    KEY idx_site_sections_enabled (is_enabled),
    KEY idx_site_sections_sort_order (sort_order),
    CONSTRAINT fk_site_sections_page_id FOREIGN KEY (page_id) REFERENCES site_pages (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_theme_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(150) NOT NULL,
    setting_value TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_theme_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    entity_key VARCHAR(190) NULL,
    page_slug VARCHAR(100) NULL,
    revision_label VARCHAR(255) NULL,
    action_type VARCHAR(80) NOT NULL,
    snapshot_json MEDIUMTEXT NOT NULL,
    created_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_site_revisions_entity_type (entity_type),
    KEY idx_site_revisions_entity_id (entity_id),
    KEY idx_site_revisions_entity_key (entity_key),
    KEY idx_site_revisions_page_slug (page_slug),
    KEY idx_site_revisions_action_type (action_type),
    KEY idx_site_revisions_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_assets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    category VARCHAR(80) NULL,
    alt_text VARCHAR(255) NULL,
    uploaded_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_media_assets_category (category),
    KEY idx_media_assets_created_at (created_at),
    KEY idx_media_assets_uploaded_by (uploaded_by_admin_id),
    CONSTRAINT fk_media_assets_uploaded_by_admin_id FOREIGN KEY (uploaded_by_admin_id) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
