CREATE DATABASE IF NOT EXISTS astrava_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE astrava_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  age INT NOT NULL DEFAULT 25,
  blood_type VARCHAR(10) NOT NULL DEFAULT 'O+',
  blood_pressure VARCHAR(30) NOT NULL DEFAULT '120/80 mmHg',
  allergy VARCHAR(255) NOT NULL DEFAULT 'Tidak ada alergi tercatat',
  height_cm DECIMAL(5,1) NOT NULL DEFAULT 165.0,
  weight_kg DECIMAL(5,1) NOT NULL DEFAULT 60.0,
  waist_cm DECIMAL(5,1) NOT NULL DEFAULT 72.0,
  water_glasses INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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

-- Akun Demo: email = nadia@astrava.id | password = password123
INSERT INTO users (id, name, full_name, email, password_hash, age, blood_type, blood_pressure, allergy, height_cm, weight_kg, waist_cm, water_glasses)
VALUES (
  1,
  'Nadia',
  'Nadia Rahma',
  'nadia@astrava.id',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  27,
  'O+',
  '118/76 mmHg',
  'Tidak ada alergi tercatat',
  165.0,
  59.4,
  72.0,
  6
) ON DUPLICATE KEY UPDATE email = email;

INSERT INTO habits (user_id, category, title, log_time, value_num, unit, log_date) VALUES
(1, 'Aktivitas Fisik', 'Yoga Pagi & Peregangan', '06:30', 25, 'mnt', CURDATE()),
(1, 'Nutrisi', 'Sarapan: Oatmeal, Pisang & Telur', '08:00', 420, 'kkal', CURDATE()),
(1, 'Nutrisi', 'Makan Siang: Nasi Merah & Ayam', '12:30', 640, 'kkal', CURDATE()),
(1, 'Aktivitas Fisik', 'Jalan Cepat Sore di Taman', '17:15', 20, 'mnt', CURDATE()),
(1, 'Tidur', 'Tidur Malam Berkualitas', '22:30', 7.5, 'jam', CURDATE());

INSERT INTO medications (id, user_id, name, med_time, dosage, taken) VALUES
(1, 1, 'Vitamin D3 1000 IU', '08:00', '1 kapsul • Sesudah sarapan', 1),
(2, 1, 'Vitamin C 500 mg', '12:30', '1 tablet • Sesudah makan siang', 1),
(3, 1, 'Omega-3 Fish Oil', '20:00', '1 softgel • Sesudah makan malam', 0),
(4, 1, 'Magnesium Glycinate', '21:30', '1 kapsul • Sebelum tidur', 0);

INSERT INTO medication_history (user_id, medication_id, name, dosage, med_time) VALUES
(1, 1, 'Vitamin D3 1000 IU', '1 kapsul • Sesudah sarapan', '08:00'),
(1, 2, 'Vitamin C 500 mg', '1 tablet • Sesudah makan siang', '12:30');
