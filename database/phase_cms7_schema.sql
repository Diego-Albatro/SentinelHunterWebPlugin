SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD COLUMN title VARCHAR(255) NULL AFTER original_name',
        'SELECT 1'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND column_name = 'title'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;

SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER uploaded_by_admin_id',
        'SELECT 1'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND column_name = 'is_archived'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;

SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD COLUMN replaced_by_asset_id BIGINT UNSIGNED NULL AFTER is_archived',
        'SELECT 1'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND column_name = 'replaced_by_asset_id'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;

SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD COLUMN updated_at DATETIME NULL AFTER created_at',
        'SELECT 1'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND column_name = 'updated_at'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;

SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD KEY idx_media_assets_archived (is_archived)',
        'SELECT 1'
    )
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND index_name = 'idx_media_assets_archived'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;

SET @cms7_sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE media_assets ADD KEY idx_media_assets_replaced_by (replaced_by_asset_id)',
        'SELECT 1'
    )
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'media_assets'
      AND index_name = 'idx_media_assets_replaced_by'
);
PREPARE cms7_stmt FROM @cms7_sql;
EXECUTE cms7_stmt;
DEALLOCATE PREPARE cms7_stmt;
