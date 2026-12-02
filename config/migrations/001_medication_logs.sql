USE astrava_db;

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

INSERT IGNORE INTO medication_logs (user_id, medication_id, dose_date, taken, taken_at)
SELECT user_id, medication_id, DATE(taken_at), 1, taken_at
FROM medication_history
WHERE medication_id IS NOT NULL AND taken_at IS NOT NULL;

INSERT IGNORE INTO medication_logs (user_id, medication_id, dose_date, taken, taken_at)
SELECT user_id, id, CURDATE(), 1, NOW()
FROM medications
WHERE taken = 1;

INSERT INTO medication_history (user_id, medication_id, name, dosage, med_time, taken_at)
SELECT ml.user_id, m.id, m.name, m.dosage, m.med_time,
       COALESCE(ml.taken_at, TIMESTAMP(ml.dose_date, '00:00:00'))
FROM medication_logs ml
JOIN medications m ON m.id = ml.medication_id AND m.user_id = ml.user_id
WHERE ml.taken = 1
  AND NOT EXISTS (
    SELECT 1 FROM medication_history mh
    WHERE mh.user_id = ml.user_id
      AND mh.medication_id = ml.medication_id
      AND DATE(mh.taken_at) = ml.dose_date
  );

UPDATE medications SET taken = 0 WHERE taken <> 0;
