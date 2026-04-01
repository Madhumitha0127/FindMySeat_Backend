-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2025 at 05:14 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `findseat`
--

-- --------------------------------------------------------

--
-- Table structure for table `csv_uploads`
--

CREATE TABLE `csv_uploads` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(1024) NOT NULL,
  `exam_date` date DEFAULT NULL,
  `session` varchar(10) DEFAULT NULL,
  `room_no` varchar(50) DEFAULT NULL,
  `students_per_room` int(11) DEFAULT NULL,
  `rows_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `csv_uploads`
--

INSERT INTO `csv_uploads` (`id`, `teacher_id`, `original_name`, `stored_name`, `file_path`, `exam_date`, `session`, `room_no`, `students_per_room`, `rows_count`, `created_at`) VALUES
(163, 1, 'upload.csv', 'csv_694d72da7b329.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_694d72da7b329.csv', NULL, NULL, '101,202,203,204,205,301,302,303,304', NULL, 0, '2025-12-25 11:52:34'),
(164, 1, 'upload.csv', 'csv_694d74da5c6f6.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_694d74da5c6f6.csv', '2025-12-27', 'AN', '201,202,203,204,205,301,302,303,304', NULL, 0, '2025-12-25 12:01:06'),
(165, 1, '', '', '', '0000-00-00', 'FN', NULL, NULL, 0, '2025-12-30 09:18:22'),
(166, 1, 'upload.csv', 'csv_6953aba926226.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953aba926226.csv', '2025-12-25', 'FN', '201,202', NULL, 0, '2025-12-30 10:38:33'),
(167, 1, 'upload.csv', 'csv_6953aba9377da.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953aba9377da.csv', '2025-12-25', 'FN', '201,202', NULL, 0, '2025-12-30 10:38:33'),
(168, 1, 'upload.csv', 'csv_6953aba95e2e8.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953aba95e2e8.csv', '2025-12-25', 'FN', '201,202', NULL, 0, '2025-12-30 10:38:33'),
(169, 1, 'upload.csv', 'csv_6953abadb172e.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953abadb172e.csv', '2025-12-25', 'FN', '201,202', NULL, 0, '2025-12-30 10:38:37'),
(170, 1, 'upload.csv', 'csv_6953e7f39eec2.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953e7f39eec2.csv', '2025-12-31', 'FN', '201,202,203', NULL, 0, '2025-12-30 14:55:47'),
(171, 1, 'upload.csv', 'csv_6953e7fc5b50a.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953e7fc5b50a.csv', '2025-12-31', 'FN', '201,202,203', NULL, 0, '2025-12-30 14:55:56'),
(172, 1, 'upload.csv', 'csv_6953e9ab0d208.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953e9ab0d208.csv', '2026-01-01', 'FN', '201,202,203,204', NULL, 0, '2025-12-30 15:03:07'),
(173, 1, 'upload.csv', 'csv_6953eb8fd3321.csv', 'C:\\xampp\\htdocs\\findseat\\api/../uploads/csv_6953eb8fd3321.csv', '2026-01-09', 'FN', '201,202,203', NULL, 0, '2025-12-30 15:11:11');

-- --------------------------------------------------------

--
-- Table structure for table `generated_seats`
--

CREATE TABLE `generated_seats` (
  `id` int(11) NOT NULL,
  `upload_id` int(11) NOT NULL,
  `seat_no` varchar(50) NOT NULL,
  `student_roll` varchar(100) DEFAULT NULL,
  `student_name` varchar(255) DEFAULT NULL,
  `room_no` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `generated_seats`
--

INSERT INTO `generated_seats` (`id`, `upload_id`, `seat_no`, `student_roll`, `student_name`, `room_no`, `created_at`) VALUES
(22934, 0, 'T4-R4C4', '252410015', 'GEA0346', '201,202,203', '2025-12-30 15:11:11');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `roll_no` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `year` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `roll_no`, `full_name`, `department`, `year`, `email`, `password`, `created_at`, `profile_image`) VALUES
(3, '252534022', 'Madhu', 'MCA', '1st Year', 'madhu@gmail.com', '$2y$10$6sGssPmvPUa9gbW6FU82cu23XuNqltZ98viemI1XKhCEvTjMI5Nma', '2025-12-21 22:53:41', NULL),
(4, '252534003', 'tamil', 'BSC', '2nd Year', 'tamila@gmail.com', '$2y$10$eSsJgJ5QTSyWZtWRGkHH5ObADCFq25PJrpY8gSHmY6Hlit1kdiuYC', '2025-12-30 10:40:07', NULL),
(5, '252534028', 'charu', 'BSC', '3rd Year', 'charu@gmail.com', '$2y$10$r/9araGMSMhewfSHXTd6jOzPKnYpMovG4Uqto.W8WdtEs9W3hrohe', '2025-12-30 15:21:54', NULL),
(8, '252534024', 'Divya', 'BCOM HON', '4th Year', 'div@gmail.com', '$2y$10$J6zLVchkpYgjlLQb1QaPxurF20LzJ3pfLu0OW.lWWH2uQFxjc60UC', '2025-12-30 15:49:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `full_name`, `department`, `email`, `password`, `created_at`, `profile_image`) VALUES
(1, 'Faculty', 'Bcom', 'faculty@example.com', '123456', '2025-12-24 02:47:48', NULL),
(9, 'Rithika', 'MCA', 'rithika@gmail.com', '$2y$10$k63rj4qMpCqGDm..WwgyqO1kIOQ0I6T8s7nrGvAgpBxXMBS6nQ99u', '2025-12-25 02:31:46', NULL),
(10, 'Priya', 'Bca', 'priyat@example.com', '$2y$10$hUyiW//23q.m7HOjhf8RiuMu7fKsV8a1hGl6QNJ1Pe6rvGtQVvPXi', '2025-12-30 09:27:02', NULL),
(11, 'tamil', 'mca', 'tamil@gmail.com', '$2y$10$7ROA0tpd.QP3Ip73Kn1ieOux6UcvmdkW3UL2UpO49YzshRlQl7/ea', '2025-12-30 10:27:15', NULL),
(12, 'Charu', 'mca', 'charu@gmail.com', '$2y$10$AKuAHKQi./o8D5WfnuBaxO2OZc65idNBYVMtpJWlOZKh15j1lYLPm', '2025-12-30 10:27:52', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `csv_uploads`
--
ALTER TABLE `csv_uploads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `generated_seats`
--
ALTER TABLE `generated_seats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `csv_uploads`
--
ALTER TABLE `csv_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=176;

--
-- AUTO_INCREMENT for table `generated_seats`
--
ALTER TABLE `generated_seats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23319;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
