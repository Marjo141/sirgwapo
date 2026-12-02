-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 09:56 AM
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
  `status` enum('Pending','Processing','Ready for Release','Released','Rejected') DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_requests`
--

INSERT INTO `document_requests` (`request_id`, `request_number`, `submission_token`, `user_id`, `document_type_id`, `purpose`, `request_date`, `status`, `rejection_reason`, `release_date`, `processed_by`, `created_at`) VALUES
(11, 'REQ-2026-000011', '53607cfc7c092d15c9dd359066146afb668406482110916d086fd737b08c5153', 6, 4, 'for scholar', '2026-12-02', 'Rejected', 'Request Does Not Meet Requirements', NULL, 7, '2026-12-02 08:39:23'),
(12, 'REQ-2026-000012', '5ab34239319f50bd3a1c87c1a78ef9a53d1223b60455fc8e49164b7429e6ebb7', 6, 5, 'jasdijfasfasf', '2026-12-02', 'Released', NULL, '2026-12-02', 7, '2026-12-02 08:43:23');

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

-- --------------------------------------------------------

--
-- Table structure for table `student_notifications`
--

CREATE TABLE `student_notifications` (
  `notification_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `rejection_reason` text DEFAULT NULL,
  `previous_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_notifications`
--

INSERT INTO `student_notifications` (`notification_id`, `user_id`, `request_id`, `message`, `rejection_reason`, `previous_status`, `new_status`, `created_at`, `read_at`) VALUES
(6, 6, 11, 'Your document request has been submitted successfully. Your request is currently pending and waiting for review by the Registrar\'s Office.', NULL, NULL, 'Pending', '2026-12-02 08:39:23', NULL),
(7, 7, 11, 'Your document request has been submitted successfully. Your request is currently pending and waiting for review by the Registrar\'s Office.', NULL, NULL, 'Pending', '2026-12-02 08:39:23', NULL),
(8, 6, 11, 'Your document request has been rejected. Please check the reason for rejection or contact the Registrar\'s Office for further assistance.', 'Request Does Not Meet Requirements', 'Pending', 'Rejected', '2026-12-02 08:41:53', NULL),
(9, 7, 11, 'Your document request has been rejected. Please check the reason for rejection or contact the Registrar\'s Office for further assistance.', 'Request Does Not Meet Requirements', 'Pending', 'Rejected', '2026-12-02 08:41:53', NULL),
(10, 6, 12, 'Your document request has been submitted successfully. Your request is currently pending and waiting for review by the Registrar\'s Office.', NULL, NULL, 'Pending', '2026-12-02 08:43:23', NULL),
(11, 7, 12, 'Your document request has been submitted successfully. Your request is currently pending and waiting for review by the Registrar\'s Office.', NULL, NULL, 'Pending', '2026-12-02 08:43:23', NULL),
(12, 6, 12, 'Your document request is now being processed. The Registrar\'s Office is currently preparing your requested document.', NULL, 'Pending', 'Processing', '2026-12-02 08:43:59', NULL),
(13, 7, 12, 'Your document request is now being processed. The Registrar\'s Office is currently preparing your requested document.', NULL, 'Pending', 'Processing', '2026-12-02 08:43:59', NULL),
(14, 6, 12, 'Your requested document is ready for release. Please proceed to the EVSU Registrar\'s Office to claim your document and settle the required payment. Kindly bring your valid ID and any necessary requirements.', NULL, 'Processing', 'Ready for Release', '2026-12-02 08:44:44', NULL),
(15, 7, 12, 'Your requested document is ready for release. Please proceed to the EVSU Registrar\'s Office to claim your document and settle the required payment. Kindly bring your valid ID and any necessary requirements.', NULL, 'Processing', 'Ready for Release', '2026-12-02 08:44:44', NULL),
(16, 6, 12, 'Your requested document has been released. Your document request has been completed. Thank you for using the EVSU Student Document Request and Tracking System.', NULL, 'Ready for Release', 'Released', '2026-12-02 08:45:54', NULL),
(17, 7, 12, 'Your requested document has been released. Your document request has been completed. Thank you for using the EVSU Student Document Request and Tracking System.', NULL, 'Ready for Release', 'Released', '2026-12-02 08:45:54', NULL);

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
(6, '2024-30407', 'permangil, jomar N.', 'jomar.permangil@evsu.edu.ph', '$2y$10$Zvxv89syEjZKMNNW6VsHKuScFwncpyIJn0wK46aD27BoQ.e2MmCXG', 'student', '2026-12-02 08:11:00'),
(7, NULL, 'Mag-usara, Angel Kristine S.', 'angelkristine.magusara@evsu.edu.ph', '$2y$10$s1ghjgi6N2tjwyLRwbpZF.k9ayfX9cGbx76v6dlqVTBZ5anMod/12', 'registrar', '2026-12-02 08:38:41');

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
-- Indexes for table `student_notifications`
--
ALTER TABLE `student_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_student_notifications_user_unread` (`user_id`,`read_at`,`created_at`),
  ADD KEY `idx_student_notifications_request` (`request_id`);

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
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `document_types`
--
ALTER TABLE `document_types`
  MODIFY `document_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `report_history`
--
ALTER TABLE `report_history`
  MODIFY `report_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `report_history_items`
--
ALTER TABLE `report_history_items`
  MODIFY `report_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_notifications`
--
ALTER TABLE `student_notifications`
  MODIFY `notification_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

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

--
-- Constraints for table `student_notifications`
--
ALTER TABLE `student_notifications`
  ADD CONSTRAINT `fk_student_notifications_request` FOREIGN KEY (`request_id`) REFERENCES `document_requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_student_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
