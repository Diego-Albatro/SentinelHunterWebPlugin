CREATE TABLE IF NOT EXISTS site_revisions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    entity_key VARCHAR(190) NULL,
    page_slug VARCHAR(100) NULL,
    revision_label VARCHAR(255) NULL,
    action_type VARCHAR(80) NOT NULL,
    snapshot_json MEDIUMTEXT NOT NULL,
    created_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    KEY idx_site_revisions_entity_type (entity_type),
    KEY idx_site_revisions_entity_id (entity_id),
    KEY idx_site_revisions_entity_key (entity_key),
    KEY idx_site_revisions_page_slug (page_slug),
    KEY idx_site_revisions_action_type (action_type),
    KEY idx_site_revisions_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
