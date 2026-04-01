-- SQL to create the student and faculty tables for the FindSeat app
-- Run this in phpMyAdmin or via the mysql client against the 'findseat' database

CREATE DATABASE IF NOT EXISTS `findseat` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `findseat`;

-- Students
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `roll_no` VARCHAR(100) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Faculty
-- Teachers (your app uses `teachers` table with `full_name` column)
CREATE TABLE IF NOT EXISTS `teachers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(255) NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Uploads and generated seats (references existing `faculty` table)
CREATE TABLE IF NOT EXISTS `csv_uploads` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `teacher_id` INT NOT NULL,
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
  KEY `idx_teacher` (`teacher_id`),
  CONSTRAINT `fk_upload_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE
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

-- Example: insert a test user (development only — plain-text password). Replace 'yourpassword' with desired password.
-- NOTE: Storing plain-text passwords is insecure. For production, use password_hash() and password_verify().
-- INSERT INTO `students` (name, email, password, roll_no, department) VALUES ('Test Student','student@example.com','yourpassword','123','CSE');
