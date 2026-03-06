-- Migration: create_bp_assessments_table.sql
CREATE TABLE IF NOT EXISTS `patient_bp_assessments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patient_id` INT NOT NULL,
  `bp_range` VARCHAR(128) NOT NULL,
  `headache` TINYINT(1) DEFAULT 0,
  `swelling` TINYINT(1) DEFAULT 0,
  `vision_issues` TINYINT(1) DEFAULT 0,
  `systolic` VARCHAR(16) DEFAULT NULL,
  `diastolic` VARCHAR(16) DEFAULT NULL,
  `doctor_note` TEXT DEFAULT NULL,
  `doctor_id` INT DEFAULT NULL,
  `status` ENUM('pending','reviewed') NOT NULL DEFAULT 'pending',
  `reviewed_at` DATETIME DEFAULT NULL,
  `review_history` JSON DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`patient_id`),
  INDEX (`doctor_id`),
  CONSTRAINT `fk_bp_patient` FOREIGN KEY (`patient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- If your MariaDB does not support JSON, change `review_history` to LONGTEXT.
