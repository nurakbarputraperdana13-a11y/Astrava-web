USE astrava_db;

CREATE TABLE IF NOT EXISTS user_profiles (
  user_id INT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  age INT NOT NULL DEFAULT 25,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS health_profiles (
  user_id INT PRIMARY KEY,
  blood_type VARCHAR(10) NOT NULL DEFAULT 'O+',
  blood_pressure VARCHAR(30) NOT NULL DEFAULT '120/80 mmHg',
  allergy VARCHAR(255) NOT NULL DEFAULT 'Tidak ada alergi tercatat',
  height_cm DECIMAL(5,1) NOT NULL DEFAULT 165.0,
  weight_kg DECIMAL(5,1) NOT NULL DEFAULT 60.0,
  waist_cm DECIMAL(5,1) NOT NULL DEFAULT 72.0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO user_profiles (user_id, full_name, age)
SELECT id, full_name, age
FROM users;

INSERT IGNORE INTO health_profiles (
  user_id, blood_type, blood_pressure, allergy, height_cm, weight_kg, waist_cm
)
SELECT id, blood_type, blood_pressure, allergy, height_cm, weight_kg, waist_cm
FROM users;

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

ALTER TABLE users
  DROP COLUMN name,
  DROP COLUMN full_name,
  DROP COLUMN age,
  DROP COLUMN blood_type,
  DROP COLUMN blood_pressure,
  DROP COLUMN allergy,
  DROP COLUMN height_cm,
  DROP COLUMN weight_kg,
  DROP COLUMN waist_cm,
  DROP COLUMN water_glasses;
