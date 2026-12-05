-- Jalankan pada database astrava_db untuk menambahkan atau memperbarui fungsi BMI.
DROP FUNCTION IF EXISTS fn_bmi;
CREATE FUNCTION fn_bmi(p_height_cm DECIMAL(5,1), p_weight_kg DECIMAL(5,1))
RETURNS DECIMAL(5,1)
DETERMINISTIC
NO SQL
RETURN ROUND(
  p_weight_kg / POW(GREATEST(0.5, p_height_cm / 100), 2),
  1
);
