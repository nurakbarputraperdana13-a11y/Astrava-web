USE astrava_db;

CREATE TABLE IF NOT EXISTS water_logs (
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  glasses INT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

SET @water_glasses_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'water_glasses'
);
SET @water_log_seed_sql = IF(
  @water_glasses_exists > 0,
  'INSERT IGNORE INTO water_logs (user_id, log_date, glasses)
   SELECT id, CURDATE(), LEAST(15, GREATEST(0, water_glasses)) FROM users',
  'INSERT IGNORE INTO water_logs (user_id, log_date, glasses)
   SELECT id, CURDATE(), 0 FROM users'
);
PREPARE water_log_seed_stmt FROM @water_log_seed_sql;
EXECUTE water_log_seed_stmt;
DEALLOCATE PREPARE water_log_seed_stmt;
