-- SentinelBuilder Pro Phase 1 optional schema.
-- This migration is intentionally not applied automatically.
-- It stores future Builder Pro page JSON without changing CMS-1 through CMS-8 tables.

CREATE TABLE IF NOT EXISTS builder_pages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_slug VARCHAR(100) NOT NULL UNIQUE,
    builder_json MEDIUMTEXT NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
