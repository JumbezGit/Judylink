-- JudyLink additive migration for an existing cPanel database.
-- Back up the database first. This script does not delete or overwrite rows.
-- It intentionally leaves site_id/developed_site_id nullable until records are reviewed.

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE IF NOT EXISTS developed_sites (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  app_url VARCHAR(255) NULL,
  business_type VARCHAR(60) NOT NULL DEFAULT 'general-business',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS business_plans (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  website_type VARCHAR(120) NOT NULL,
  developed_site_id VARCHAR(60) NULL,
  business_type VARCHAR(60) NOT NULL DEFAULT 'general-business',
  icon VARCHAR(80) NOT NULL DEFAULT 'fa-briefcase',
  audience TEXT NOT NULL,
  monthly_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  setup_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  billing VARCHAR(40) NOT NULL DEFAULT 'per month',
  features JSON NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_business_plans_developed_site (developed_site_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS judylink_add_column_if_missing;
DELIMITER $$
CREATE PROCEDURE judylink_add_column_if_missing(
  IN p_table VARCHAR(64),
  IN p_column VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = p_table
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = p_table AND column_name = p_column
  ) THEN
    SET @judylink_sql = CONCAT(
      'ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition
    );
    PREPARE judylink_statement FROM @judylink_sql;
    EXECUTE judylink_statement;
    DEALLOCATE PREPARE judylink_statement;
  END IF;
END$$
DELIMITER ;

CALL judylink_add_column_if_missing('company_sites', 'developed_site_id', 'VARCHAR(60) NULL AFTER plan_name');
CALL judylink_add_column_if_missing('company_sites', 'business_type', "VARCHAR(60) NOT NULL DEFAULT 'tours-travel' AFTER plan_name");
CALL judylink_add_column_if_missing('business_plans', 'developed_site_id', 'VARCHAR(60) NULL AFTER website_type');
CALL judylink_add_column_if_missing('business_plans', 'business_type', "VARCHAR(60) NOT NULL DEFAULT 'general-business' AFTER developed_site_id");

CALL judylink_add_column_if_missing('tours', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('gallery_items', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('bookings', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('staff_invites', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('staffs', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('staff_uploads', 'site_id', 'INT UNSIGNED NULL AFTER id');
CALL judylink_add_column_if_missing('staff_tasks', 'site_id', 'INT UNSIGNED NULL AFTER id');

DROP PROCEDURE judylink_add_column_if_missing;

-- Add non-unique indexes only. Unique indexes are intentionally deferred until
-- legacy rows have been mapped and duplicate slugs/plan assignments reviewed.
DROP PROCEDURE IF EXISTS judylink_add_index_if_missing;
DELIMITER $$
CREATE PROCEDURE judylink_add_index_if_missing(
  IN p_table VARCHAR(64),
  IN p_index VARCHAR(64),
  IN p_column VARCHAR(64)
)
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = p_table
  ) AND EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = p_table AND column_name = p_column
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = p_table AND index_name = p_index
  ) THEN
    SET @judylink_sql = CONCAT(
      'ALTER TABLE `', p_table, '` ADD INDEX `', p_index, '` (`', p_column, '`)'
    );
    PREPARE judylink_statement FROM @judylink_sql;
    EXECUTE judylink_statement;
    DEALLOCATE PREPARE judylink_statement;
  END IF;
END$$
DELIMITER ;

CALL judylink_add_index_if_missing('tours', 'idx_tours_site', 'site_id');
CALL judylink_add_index_if_missing('gallery_items', 'idx_gallery_site', 'site_id');
CALL judylink_add_index_if_missing('bookings', 'idx_bookings_site', 'site_id');
CALL judylink_add_index_if_missing('staff_invites', 'idx_staff_invites_site', 'site_id');
CALL judylink_add_index_if_missing('staffs', 'idx_staffs_site', 'site_id');
CALL judylink_add_index_if_missing('staff_uploads', 'idx_staff_uploads_site', 'site_id');
CALL judylink_add_index_if_missing('staff_tasks', 'idx_staff_tasks_site', 'site_id');
CALL judylink_add_index_if_missing('business_plans', 'idx_business_plans_developed_site', 'developed_site_id');

DROP PROCEDURE judylink_add_index_if_missing;

SELECT 'Migration complete. Review NULL site_id/developed_site_id rows before assigning ownership.' AS result;
