-- Seating/upload-related tables for FindSeat
-- Run this after your main create_tables.sql or together in phpMyAdmin

-- Note: your project already has a `faculty` table. We reference that instead of creating a `teachers` table.
CREATE TABLE IF NOT EXISTS `csv_uploads` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `faculty_id` INT NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(1024) NOT NULL,
  `exam_date` DATE DEFAULT NULL,
  `session` VARCHAR(10) DEFAULT NULL,
  `room_no` VARCHAR(50) DEFAULT NULL,
  `students_per_room` INT DEFAULT NULL,
  `rows_count` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faculty` (`faculty_id`),
  CONSTRAINT `fk_upload_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `generated_seats` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `upload_id` INT NOT NULL,
  `seat_no` VARCHAR(50) NOT NULL,
  `student_roll` VARCHAR(100) DEFAULT NULL,
  `student_name` VARCHAR(255) DEFAULT NULL,
  `room_no` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_upload` (`upload_id`),
  CONSTRAINT `fk_seat_upload` FOREIGN KEY (`upload_id`) REFERENCES `csv_uploads`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
