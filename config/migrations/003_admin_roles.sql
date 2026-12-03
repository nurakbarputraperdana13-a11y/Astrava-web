SET @admin_role_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'role'
);
SET @admin_role_sql = IF(
  @admin_role_exists = 0,
  'ALTER TABLE users ADD COLUMN role ENUM(''user'', ''admin'') NOT NULL DEFAULT ''user'' AFTER password_hash',
  'SELECT 1'
);
PREPARE admin_role_stmt FROM @admin_role_sql;
EXECUTE admin_role_stmt;
DEALLOCATE PREPARE admin_role_stmt;

SET @account_status_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'account_status'
);
SET @account_status_sql = IF(
  @account_status_exists = 0,
  'ALTER TABLE users ADD COLUMN account_status ENUM(''active'', ''suspended'', ''deleted'') NOT NULL DEFAULT ''active'' AFTER role',
  'SELECT 1'
);
PREPARE account_status_stmt FROM @account_status_sql;
EXECUTE account_status_stmt;
DEALLOCATE PREPARE account_status_stmt;

SET @deleted_at_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'deleted_at'
);
SET @deleted_at_sql = IF(
  @deleted_at_exists = 0,
  'ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER account_status',
  'SELECT 1'
);
PREPARE deleted_at_stmt FROM @deleted_at_sql;
EXECUTE deleted_at_stmt;
DEALLOCATE PREPARE deleted_at_stmt;

SET @last_login_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'last_login_at'
);
SET @last_login_sql = IF(
  @last_login_exists = 0,
  'ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER deleted_at',
  'SELECT 1'
);
PREPARE last_login_stmt FROM @last_login_sql;
EXECUTE last_login_stmt;
DEALLOCATE PREPARE last_login_stmt;

SET @last_activity_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'last_activity_at'
);
SET @last_activity_sql = IF(
  @last_activity_exists = 0,
  'ALTER TABLE users ADD COLUMN last_activity_at DATETIME NULL DEFAULT NULL AFTER last_login_at',
  'SELECT 1'
);
PREPARE last_activity_stmt FROM @last_activity_sql;
EXECUTE last_activity_stmt;
DEALLOCATE PREPARE last_activity_stmt;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NULL,
  target_user_id INT NULL,
  action_type VARCHAR(50) NOT NULL,
  details VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_audit_created_at (created_at),
  INDEX idx_admin_audit_target (target_user_id),
  FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL
);
