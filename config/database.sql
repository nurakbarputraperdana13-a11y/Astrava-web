CREATE DATABASE IF NOT EXISTS astrava_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE astrava_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  account_status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
  deleted_at DATETIME NULL DEFAULT NULL,
  last_login_at DATETIME NULL DEFAULT NULL,
  last_activity_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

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

CREATE TABLE IF NOT EXISTS water_logs (
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  glasses INT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS habits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category ENUM('Aktivitas Fisik', 'Tidur', 'Nutrisi') NOT NULL,
  title VARCHAR(180) NOT NULL,
  log_time VARCHAR(10) NOT NULL,
  value_num DECIMAL(8,1) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  log_date DATE NOT NULL DEFAULT (CURRENT_DATE),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS medications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  med_time VARCHAR(10) NOT NULL,
  dosage VARCHAR(180) NOT NULL,
  taken TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS medication_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  medication_id INT NULL,
  name VARCHAR(150) NOT NULL,
  dosage VARCHAR(180) NOT NULL,
  med_time VARCHAR(10) NOT NULL,
  taken_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS medication_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  medication_id INT NOT NULL,
  dose_date DATE NOT NULL,
  taken TINYINT(1) NOT NULL DEFAULT 1,
  taken_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_medication_daily (medication_id, dose_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- Akun Demo: email = nadia@astrava.id | password = password
INSERT INTO users (id, email, password_hash)
VALUES (
  1,
  'nadia@astrava.id',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
) ON DUPLICATE KEY UPDATE email = email;

INSERT INTO user_profiles (user_id, full_name, age)
VALUES (1, 'Nadia Rahma', 27)
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), age = VALUES(age);

INSERT INTO health_profiles (user_id, blood_type, blood_pressure, allergy, height_cm, weight_kg, waist_cm)
VALUES (1, 'O+', '118/76 mmHg', 'Tidak ada alergi tercatat', 165.0, 59.4, 72.0)
ON DUPLICATE KEY UPDATE blood_type = VALUES(blood_type);

INSERT IGNORE INTO water_logs (user_id, log_date, glasses)
SELECT id, CURDATE(), IF(id = 1, 6, 0) FROM users;

INSERT INTO habits (user_id, category, title, log_time, value_num, unit, log_date) VALUES
(1, 'Aktivitas Fisik', 'Yoga Pagi & Peregangan', '06:30', 25, 'mnt', CURDATE()),
(1, 'Nutrisi', 'Sarapan: Oatmeal, Pisang & Telur', '08:00', 420, 'kkal', CURDATE()),
(1, 'Nutrisi', 'Makan Siang: Nasi Merah & Ayam', '12:30', 640, 'kkal', CURDATE()),
(1, 'Aktivitas Fisik', 'Jalan Cepat Sore di Taman', '17:15', 20, 'mnt', CURDATE()),
(1, 'Tidur', 'Tidur Malam Berkualitas', '22:30', 7.5, 'jam', CURDATE());

INSERT INTO medications (id, user_id, name, med_time, dosage, taken) VALUES
(1, 1, 'Vitamin D3 1000 IU', '08:00', '1 kapsul • Sesudah sarapan', 0),
(2, 1, 'Vitamin C 500 mg', '12:30', '1 tablet • Sesudah makan siang', 0),
(3, 1, 'Omega-3 Fish Oil', '20:00', '1 softgel • Sesudah makan malam', 0),
(4, 1, 'Magnesium Glycinate', '21:30', '1 kapsul • Sebelum tidur', 0);

INSERT INTO medication_history (user_id, medication_id, name, dosage, med_time) VALUES
(1, 1, 'Vitamin D3 1000 IU', '1 kapsul • Sesudah sarapan', '08:00'),
(1, 2, 'Vitamin C 500 mg', '1 tablet • Sesudah makan siang', '12:30');

INSERT IGNORE INTO medication_logs (user_id, medication_id, dose_date, taken, taken_at)
SELECT user_id, medication_id, DATE(taken_at), 1, taken_at
FROM medication_history
WHERE medication_id IS NOT NULL AND taken_at IS NOT NULL;

-- Stored function untuk menghitung BMI dengan tinggi dalam sentimeter dan berat dalam kilogram.
DROP FUNCTION IF EXISTS fn_bmi;
CREATE FUNCTION fn_bmi(p_height_cm DECIMAL(5,1), p_weight_kg DECIMAL(5,1))
RETURNS DECIMAL(5,1)
DETERMINISTIC
NO SQL
RETURN ROUND(
  p_weight_kg / POW(GREATEST(0.5, p_height_cm / 100), 2),
  1
);
