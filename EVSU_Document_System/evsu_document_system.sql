-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 07:04 AM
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
-- Database: `evsu_document_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `document_requests`
--

CREATE TABLE `document_requests` (
  `request_id` int(11) NOT NULL,
  `request_number` varchar(30) NOT NULL,
  `submission_token` char(64) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `document_type_id` int(11) NOT NULL,
  `purpose` text NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('Pending','Processing','Ready for Release','Released') DEFAULT 'Pending',
  `release_date` date DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_requests`
--

INSERT INTO `document_requests` (`request_id`, `request_number`, `submission_token`, `user_id`, `document_type_id`, `purpose`, `request_date`, `status`, `release_date`, `processed_by`, `created_at`) VALUES
(1, 'REQ-2026-000001', NULL, 2, 4, 'dd', '2026-11-27', 'Ready for Release', NULL, 1, '2026-11-27 07:49:49'),
(2, 'REQ-2026-000002', NULL, 3, 2, 'dqwdwd', '2026-11-27', 'Released', '2026-11-27', 1, '2026-11-27 10:09:24'),
(3, 'REQ-2026-000003', '72fb56b195e5fb5dd7350affa365f6ab41604d93f533a16883f30671206c285c', 3, 4, 'uyjth', '2026-11-27', 'Pending', NULL, NULL, '2026-11-27 10:58:13'),
(4, 'REQ-2026-000004', '0aa2a767a864dd2c84f7f6991f5dc56fb270509ba1bb42c7a0a369b6f5c3d77f', 3, 3, 'for scholarship', '2026-11-29', 'Released', '2026-12-02', 1, '2026-11-29 11:28:49'),
(5, 'REQ-2026-000005', '61f09b439c330d4b0244eb5ff4727382ffa3fdab6d9798a151362a67c5e49013', 3, 4, 'bnjhbhjvhv', '2026-12-02', 'Ready for Release', NULL, 1, '2026-12-02 01:28:59'),
(6, 'REQ-2026-000006', '1d38d3e8ba60a6f3cb194ac62a846d551c7ea7cc82bec04c1737708b0f3064a4', 2, 5, 'frgergfer', '2026-12-02', 'Ready for Release', NULL, 1, '2026-12-02 02:35:15');

-- --------------------------------------------------------

--
-- Table structure for table `document_types`
--

CREATE TABLE `document_types` (
  `document_type_id` int(11) NOT NULL,
  `document_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_types`
--

INSERT INTO `document_types` (`document_type_id`, `document_name`, `description`, `is_active`) VALUES
(1, 'Transcript of Records', 'Official academic transcript', 1),
(2, 'Honorable Dismissal', 'Transfer credential', 1),
(3, 'Certificate of Enrollment', 'Proof of enrollment', 1),
(4, 'Certificate of Grades', 'Academic grade certification', 1),
(5, 'Certificate of Graduation', 'Proof of graduation', 1);

-- --------------------------------------------------------

--
-- Table structure for table `report_history`
--

CREATE TABLE `report_history` (
  `report_id` int(10) UNSIGNED NOT NULL,
  `generated_by` int(11) DEFAULT NULL,
  `generated_by_name` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status_filter` varchar(30) DEFAULT NULL,
  `record_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_history`
--

INSERT INTO `report_history` (`report_id`, `generated_by`, `generated_by_name`, `start_date`, `end_date`, `status_filter`, `record_count`, `generated_at`) VALUES
(1, 1, 'jomar', '2026-11-01', '2026-11-27', NULL, 1, '2026-11-27 09:53:46'),
(2, 1, 'jomar', '2026-11-01', '2026-11-27', NULL, 1, '2026-11-27 09:54:11');

-- --------------------------------------------------------

--
-- Table structure for table `report_history_items`
--

CREATE TABLE `report_history_items` (
  `report_item_id` int(10) UNSIGNED NOT NULL,
  `report_id` int(10) UNSIGNED NOT NULL,
  `row_number` int(10) UNSIGNED NOT NULL,
  `request_number` varchar(30) NOT NULL,
  `student_id` varchar(30) DEFAULT NULL,
  `student_name` varchar(150) NOT NULL,
  `document_name` varchar(150) NOT NULL,
  `request_date` date NOT NULL,
  `status` varchar(30) NOT NULL,
  `release_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_history_items`
--

INSERT INTO `report_history_items` (`report_item_id`, `report_id`, `row_number`, `request_number`, `student_id`, `student_name`, `document_name`, `request_date`, `status`, `release_date`) VALUES
(1, 1, 1, 'REQ-2026-000001', '2024-30407', 'Permangil, Jomar N.', 'Certificate of Grades', '2026-11-27', 'Processing', NULL),
(2, 2, 1, 'REQ-2026-000001', '2024-30407', 'Permangil, Jomar N.', 'Certificate of Grades', '2026-11-27', 'Processing', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `student_id` varchar(30) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','registrar') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `student_id`, `full_name`, `email`, `password`, `role`, `created_at`) VALUES
(1, NULL, 'jomar', 'jomarpermangil29@gmail.com', '$2y$10$rZBlkv5gLAqGIbOoNE32xelKRuxKDD1T9u8Jv3P/cJge/vurrq51S', 'registrar', '2026-11-27 07:21:32'),
(2, '2024-30407', 'Permangil, Jomar N.', 'jomar@gmail.com', '$2y$10$73TLepplxgnrNWLctmzckeGgiKKxquFRPXduP8C25Ks1UzjhcyGtC', 'student', '2026-11-27 07:27:11'),
(3, '2024-32657', 'Mag-usaras, Angel S.', 'angel@gmail.com', '$2y$10$wEYYYt6GCPfjS0dMUUx1JOYhXYAHryz/mbjjiwLOEeEDrhDyol63e', 'student', '2026-11-27 10:08:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `request_number` (`request_number`),
  ADD UNIQUE KEY `uq_document_requests_submission_token` (`submission_token`),
  ADD KEY `document_type_id` (`document_type_id`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `idx_document_requests_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_document_requests_created` (`created_at`),
  ADD KEY `idx_document_requests_date_status` (`request_date`,`status`);

--
-- Indexes for table `document_types`
--
ALTER TABLE `document_types`
  ADD PRIMARY KEY (`document_type_id`);

--
-- Indexes for table `report_history`
--
ALTER TABLE `report_history`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `idx_report_history_generated_at` (`generated_at`),
  ADD KEY `fk_report_history_user` (`generated_by`);

--
-- Indexes for table `report_history_items`
--
ALTER TABLE `report_history_items`
  ADD PRIMARY KEY (`report_item_id`),
  ADD UNIQUE KEY `uq_report_history_row` (`report_id`,`row_number`),
  ADD KEY `idx_report_history_items_report` (`report_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `document_requests`
--
ALTER TABLE `document_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `document_types`
--
ALTER TABLE `document_types`
  MODIFY `document_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `report_history`
--
ALTER TABLE `report_history`
  MODIFY `report_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `report_history_items`
--
ALTER TABLE `report_history_items`
  MODIFY `report_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD CONSTRAINT `document_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `document_requests_ibfk_2` FOREIGN KEY (`document_type_id`) REFERENCES `document_types` (`document_type_id`),
  ADD CONSTRAINT `document_requests_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `report_history`
--
ALTER TABLE `report_history`
  ADD CONSTRAINT `fk_report_history_user` FOREIGN KEY (`generated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `report_history_items`
--
ALTER TABLE `report_history_items`
  ADD CONSTRAINT `fk_report_history_items_report` FOREIGN KEY (`report_id`) REFERENCES `report_history` (`report_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
