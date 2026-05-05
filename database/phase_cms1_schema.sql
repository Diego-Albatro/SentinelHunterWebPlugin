-- CMS-1 website editor tables for SentinelHunter.
-- Safe for existing installs: creates only missing CMS tables.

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
