USE astrava_db;

CREATE TABLE IF NOT EXISTS water_logs (
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  glasses INT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO water_logs (user_id, log_date, glasses)
SELECT id, CURDATE(), LEAST(15, GREATEST(0, water_glasses))
FROM users;
