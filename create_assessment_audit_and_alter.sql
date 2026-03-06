-- Single-table migration: add review/audit fields to `patient_anemia_assessments`
-- This keeps history in a JSON array column `review_history` on the same table.

ALTER TABLE patient_anemia_assessments
  ADD COLUMN reviewed_at DATETIME DEFAULT NULL,
  ADD COLUMN rbc FLOAT DEFAULT NULL,
  ADD COLUMN mentzer_index FLOAT DEFAULT NULL,
  ADD COLUMN review_history JSON DEFAULT NULL;

-- Notes:
-- 1) Run this migration after creating `patient_anemia_assessments` if you don't have these columns.
-- 2) `review_history` will contain a JSON array of objects: [{changed_by, role, changes, created_at}, ...]
