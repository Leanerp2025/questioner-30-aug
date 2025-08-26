-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 26, 2025 at 09:33 AM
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
-- Database: `db_as`
--

-- --------------------------------------------------------

--
-- Table structure for table `answers`
--

CREATE TABLE `answers` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `section_name` varchar(32) NOT NULL,
  `question_number` varchar(16) NOT NULL,
  `rating` tinyint(4) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `answers`
--

INSERT INTO `answers` (`id`, `submission_id`, `section_name`, `question_number`, `rating`, `remarks`, `image_path`, `created_at`) VALUES
(1, 1, 'DWM', '1', 4, 'Good design practices observed', '', '2025-08-25 06:07:30'),
(2, 1, 'DWM', '2', 3, 'Work procedures need improvement', '', '2025-08-25 06:07:30'),
(3, 1, 'DWM', '3', 5, 'Excellent maintenance system', '', '2025-08-25 06:07:30'),
(4, 2, 'DWM', '1', 1, '', '', '2025-08-25 09:16:07'),
(5, 2, 'DWM', '2', 1, '', '', '2025-08-25 09:16:07'),
(6, 2, 'DWM', '3', 1, '', '', '2025-08-25 09:16:07'),
(7, 2, 'DWM', '4', 1, '', '', '2025-08-25 09:16:07'),
(8, 2, 'DWM', '5', 1, '', '', '2025-08-25 09:16:07'),
(9, 2, 'DWM', '6', 1, '', '', '2025-08-25 09:16:07'),
(10, 2, 'DWM', '7', 1, '', '', '2025-08-25 09:16:07'),
(11, 2, 'DWM', '8', 1, '', '', '2025-08-25 09:16:07'),
(12, 2, 'DWM', '9', 1, '', '', '2025-08-25 09:16:07'),
(13, 2, 'DWM', '10', 1, '', '', '2025-08-25 09:16:07'),
(14, 2, 'DWM', '1_1', 2, 'Y', '', '2025-08-25 09:17:03'),
(15, 2, 'DWM', '2_1', 2, '', '', '2025-08-25 09:17:03'),
(16, 2, 'DWM', '3_1', 2, '', '', '2025-08-25 09:17:03'),
(17, 2, 'DWM', '4_1', 2, '', '', '2025-08-25 09:17:03'),
(18, 2, 'DWM', '5_1', 2, '', '', '2025-08-25 09:17:03'),
(19, 2, 'DWM', '6_1', 2, '', '', '2025-08-25 09:17:03'),
(20, 2, 'DWM', '7_1', 2, '', '', '2025-08-25 09:17:03'),
(21, 2, 'DWM', '8_1', 2, '', '', '2025-08-25 09:17:03'),
(22, 2, 'DWM', '9_1', 2, '', '', '2025-08-25 09:17:03'),
(23, 2, 'DWM', '10_1', 2, 'Y', '', '2025-08-25 09:17:03'),
(24, 4, 'DWM', '1', 3, '', '', '2025-08-25 13:04:14'),
(25, 4, 'DWM', '2', 5, '', '', '2025-08-25 13:04:14'),
(26, 4, 'DWM', '3', 1, '', '', '2025-08-25 13:04:14'),
(27, 4, 'DWM', '4', 4, '', '', '2025-08-25 13:04:14'),
(28, 4, 'DWM', '5', 4, '', '', '2025-08-25 13:04:14'),
(29, 4, 'DWM', '6', 5, '', '', '2025-08-25 13:04:14'),
(30, 4, 'DWM', '7', 3, 'Not clear', '', '2025-08-25 13:04:14'),
(31, 4, 'DWM', '8', 1, '', '', '2025-08-25 13:04:14'),
(32, 4, 'DWM', '9', 2, '', '', '2025-08-25 13:04:14'),
(33, 4, 'DWM', '10', 1, '', '', '2025-08-25 13:04:14'),
(34, 4, 'DWM', '1_1', 3, '', '', '2025-08-25 13:06:40'),
(35, 4, 'DWM', '2_1', 2, '', '', '2025-08-25 13:06:40'),
(36, 4, 'DWM', '3_1', 4, '', '', '2025-08-25 13:06:40'),
(37, 4, 'DWM', '4_1', 5, '', '', '2025-08-25 13:06:40'),
(38, 4, 'DWM', '5_1', 5, '', '', '2025-08-25 13:06:40'),
(39, 4, 'DWM', '6_1', 1, '', '', '2025-08-25 13:06:40'),
(40, 4, 'DWM', '7_1', 4, '', '', '2025-08-25 13:06:40'),
(41, 4, 'DWM', '8_1', 3, '', '', '2025-08-25 13:06:40'),
(42, 4, 'DWM', '9_1', 3, '', '', '2025-08-25 13:06:40'),
(43, 4, 'DWM', '10_1', 3, '', '', '2025-08-25 13:06:40'),
(44, 4, 'DWM', '1_2', 3, '', '', '2025-08-25 13:07:26'),
(45, 4, 'DWM', '2_2', 2, '', '', '2025-08-25 13:07:26'),
(46, 4, 'DWM', '3_2', 1, '', '', '2025-08-25 13:07:26'),
(47, 4, 'DWM', '4_2', 3, '', '', '2025-08-25 13:07:26'),
(48, 4, 'DWM', '5_2', 2, '', '', '2025-08-25 13:07:26'),
(49, 4, 'DWM', '6_2', 1, '', '', '2025-08-25 13:07:26'),
(50, 4, 'DWM', '7_2', 1, '', '', '2025-08-25 13:07:26'),
(51, 4, 'DWM', '8_2', 1, '', '', '2025-08-25 13:07:26'),
(52, 4, 'DWM', '9_2', 1, '', '', '2025-08-25 13:07:26'),
(53, 4, 'DWM', '10_2', 3, '', '', '2025-08-25 13:07:26'),
(54, 5, 'DWM', '1', 1, '', '', '2025-08-26 05:24:44'),
(55, 5, 'DWM', '2', 1, '', '', '2025-08-26 05:24:44'),
(56, 5, 'DWM', '3', 1, '', '', '2025-08-26 05:24:44'),
(57, 5, 'DWM', '4', 1, '', '', '2025-08-26 05:24:44'),
(58, 5, 'DWM', '5', 1, '', '', '2025-08-26 05:24:44'),
(59, 5, 'DWM', '6', 1, '', '', '2025-08-26 05:24:44'),
(60, 5, 'DWM', '7', 1, '', '', '2025-08-26 05:24:44'),
(61, 5, 'DWM', '8', 1, '', '', '2025-08-26 05:24:44'),
(62, 5, 'DWM', '9', 1, '', '', '2025-08-26 05:24:44'),
(63, 5, 'DWM', '10', 1, '', '', '2025-08-26 05:24:44'),
(64, 5, 'HRMS', '1', 2, '', '', '2025-08-26 05:25:20'),
(65, 5, 'HRMS', '2', 2, '', '', '2025-08-26 05:25:20'),
(66, 5, 'HRMS', '3', 2, '', '', '2025-08-26 05:25:20'),
(67, 5, 'HRMS', '4', 2, '', '', '2025-08-26 05:25:20'),
(68, 5, 'HRMS', '5', 2, '', '', '2025-08-26 05:25:20'),
(69, 5, 'HRMS', '6', 2, '', '', '2025-08-26 05:25:20'),
(70, 5, 'HRMS', '7', 2, '', '', '2025-08-26 05:25:20'),
(71, 5, 'HRMS', '8', 2, '', '', '2025-08-26 05:25:20'),
(72, 5, 'HRMS', '9', 2, '', '', '2025-08-26 05:25:20'),
(73, 5, 'HRMS', '10', 2, '', '', '2025-08-26 05:25:20'),
(74, 6, 'STORES', '1', 1, '', 'uploads/stores/q1/20250826_084141_68ad5725ef574.jpeg', '2025-08-26 06:41:42'),
(75, 6, 'STORES', '2', 1, '', '', '2025-08-26 06:41:42'),
(76, 6, 'STORES', '3', 1, '', '', '2025-08-26 06:41:42'),
(77, 6, 'STORES', '4', 1, '', '', '2025-08-26 06:41:42'),
(78, 6, 'STORES', '5', 1, '', '', '2025-08-26 06:41:42'),
(79, 6, 'STORES', '6', 1, '', '', '2025-08-26 06:41:42'),
(80, 6, 'STORES', '7', 1, '', '', '2025-08-26 06:41:42'),
(81, 6, 'STORES', '8', 1, '', '', '2025-08-26 06:41:42'),
(82, 6, 'STORES', '9', 1, '', '', '2025-08-26 06:41:42'),
(83, 6, 'STORES', '10', 1, '', '', '2025-08-26 06:41:42'),
(84, 7, 'PROD', '1', 5, '', '', '2025-08-26 07:28:18'),
(85, 7, 'PROD', '2', 5, '', '', '2025-08-26 07:28:18'),
(86, 7, 'PROD', '3', 5, '', '', '2025-08-26 07:28:18'),
(87, 7, 'PROD', '4', 5, '', '', '2025-08-26 07:28:18'),
(88, 7, 'PROD', '5', 5, '', '', '2025-08-26 07:28:18'),
(89, 7, 'PROD', '6', 5, '', '', '2025-08-26 07:28:18'),
(90, 7, 'PROD', '7', 5, '', '', '2025-08-26 07:28:18'),
(91, 7, 'PROD', '8', 5, '', '', '2025-08-26 07:28:18'),
(92, 7, 'PROD', '9', 5, '', '', '2025-08-26 07:28:18'),
(93, 7, 'PROD', '10', 5, '', 'uploads/7_Nithin_R/prod/q10/20250826_092818_68ad6212541ea.jpeg', '2025-08-26 07:28:18');

-- --------------------------------------------------------

--
-- Table structure for table `general_details`
--

CREATE TABLE `general_details` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `company_name` text DEFAULT NULL,
  `annual_turnover` text DEFAULT NULL,
  `number_of_units` text DEFAULT NULL,
  `company_type` text DEFAULT NULL,
  `plant_capacity` text DEFAULT NULL,
  `total_manpower` text DEFAULT NULL,
  `operating_hours` text DEFAULT NULL,
  `number_of_dept` text DEFAULT NULL,
  `ot_policy` text DEFAULT NULL,
  `incentive_policy` text DEFAULT NULL,
  `vision` text DEFAULT NULL,
  `mission` text DEFAULT NULL,
  `major_customers` text DEFAULT NULL,
  `major_products` text DEFAULT NULL,
  `required_improvements` text DEFAULT NULL,
  `current_projects` text DEFAULT NULL,
  `expansion_plan` text DEFAULT NULL,
  `erp_usage` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `general_details`
--

INSERT INTO `general_details` (`id`, `submission_id`, `company_name`, `annual_turnover`, `number_of_units`, `company_type`, `plant_capacity`, `total_manpower`, `operating_hours`, `number_of_dept`, `ot_policy`, `incentive_policy`, `vision`, `mission`, `major_customers`, `major_products`, `required_improvements`, `current_projects`, `expansion_plan`, `erp_usage`, `created_at`) VALUES
(1, 1, 'Sample Company Ltd', '10M USD', '2', 'Manufacturing', '1000 units/day', '50', '8 hours', '5', 'Standard OT policy', 'Performance based', 'To be the best', 'Excellence in operations', 'Major retailers', 'Consumer products', 'Process improvement', 'Quality enhancement', 'Capacity expansion', 'SAP ERP', '2025-08-25 06:07:30'),
(2, 2, 'A', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', 'c', '2025-08-25 09:15:32'),
(3, 3, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-25 12:06:02'),
(4, 4, 'LOU', 'qhdg', '123', 'daf', 'qdwef', 'w3122', 'ew', 'qdeqw', 'dew', 'dq', 'qdqd', 'qdeq', 'qedq', 'qdqd', 'fwrfre', 'gergfe', 'rre', 'rtre', '2025-08-25 13:03:32'),
(5, 5, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-26 05:24:21'),
(6, 6, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-26 05:30:23'),
(7, 7, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-26 07:27:27');

-- --------------------------------------------------------

--
-- Table structure for table `section_descriptions`
--

CREATE TABLE `section_descriptions` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `section_name` varchar(32) NOT NULL,
  `fill_number` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_descriptions`
--

INSERT INTO `section_descriptions` (`id`, `submission_id`, `section_name`, `fill_number`, `description`, `created_at`) VALUES
(1, 1, 'DWM', 1, 'Design, Work, and Maintenance section assessment', '2025-08-25 06:07:30'),
(2, 2, 'DWM', 1, 'XYZ', '2025-08-25 09:16:07'),
(3, 4, 'DWM', 2, 'Unit 2', '2025-08-25 13:06:40');

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `assessment_date` date NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `designation` varchar(255) DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `finalized` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`id`, `organization_name`, `location`, `assessment_date`, `name`, `designation`, `submitted_at`, `finalized`) VALUES
(1, 'Sample Company', 'Sample Location', '2024-01-01', 'John Doe', 'Manager', '2025-08-25 06:07:30', 1),
(2, 'LOUBE', 'Bengaluru', '2025-08-25', 'Nithin R', 'SWE', '2025-08-25 09:17:03', 1),
(3, 'LOUBE', '', '2025-08-25', 'Nithin R', '', NULL, 0),
(4, 'LoU Test', 'Bangalore', '2025-08-25', 'Nithin, Srikanth', 'Director,It Support', '2025-08-25 13:07:26', 1),
(5, 'LOUBE', '', '2025-08-26', 'Nithin R', '', '2025-08-26 05:25:20', 1),
(6, 'LOUBE', '', '2025-08-26', 'Nithin R', '', '2025-08-26 06:41:42', 1),
(7, 'LOUBE', '', '2025-08-26', 'Nithin R', '', '2025-08-26 07:28:18', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `answers`
--
ALTER TABLE `answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_submission` (`submission_id`);

--
-- Indexes for table `general_details`
--
ALTER TABLE `general_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `submission_id` (`submission_id`);

--
-- Indexes for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `submission_id` (`submission_id`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `answers`
--
ALTER TABLE `answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `general_details`
--
ALTER TABLE `general_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `answers`
--
ALTER TABLE `answers`
  ADD CONSTRAINT `answers_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `general_details`
--
ALTER TABLE `general_details`
  ADD CONSTRAINT `general_details_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  ADD CONSTRAINT `section_descriptions_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
