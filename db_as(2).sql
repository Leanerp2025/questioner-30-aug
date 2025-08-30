-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 30, 2025 at 01:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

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
(1, 1, 'DWM', '1', 1, '', 'uploads/1_Nithin_R/dwm/q1/20250830_111528_68b2c1303bad5.jpeg', '2025-08-30 09:15:28'),
(2, 1, 'DWM', '2', 1, '', '', '2025-08-30 09:15:28'),
(3, 1, 'DWM', '3', 1, '', '', '2025-08-30 09:15:28'),
(4, 1, 'DWM', '4', 1, '', '', '2025-08-30 09:15:28'),
(5, 1, 'DWM', '5', 1, '', '', '2025-08-30 09:15:28'),
(6, 1, 'DWM', '6', 1, '', '', '2025-08-30 09:15:28'),
(7, 1, 'DWM', '7', 1, '', '', '2025-08-30 09:15:28'),
(8, 1, 'DWM', '8', 1, '', '', '2025-08-30 09:15:28'),
(9, 1, 'DWM', '9', 1, '', '', '2025-08-30 09:15:28'),
(10, 1, 'DWM', '10', 1, '', '', '2025-08-30 09:15:29'),
(11, 1, 'DWM', '1_1', 2, '', 'uploads/1_Nithin_R/dwm/q1/20250830_111623_68b2c1677237b.jpeg', '2025-08-30 09:16:23'),
(12, 1, 'DWM', '2_1', 2, '', '', '2025-08-30 09:16:23'),
(13, 1, 'DWM', '3_1', 2, '', '', '2025-08-30 09:16:23'),
(14, 1, 'DWM', '4_1', 2, '', '', '2025-08-30 09:16:23'),
(15, 1, 'DWM', '5_1', 2, '', '', '2025-08-30 09:16:23'),
(16, 1, 'DWM', '6_1', 2, '', '', '2025-08-30 09:16:23'),
(17, 1, 'DWM', '7_1', 2, '', '', '2025-08-30 09:16:23'),
(18, 1, 'DWM', '8_1', 2, '', '', '2025-08-30 09:16:23'),
(19, 1, 'DWM', '9_1', 2, '', '', '2025-08-30 09:16:24'),
(20, 1, 'DWM', '10_1', 2, 'cacadcadcacasc', '', '2025-08-30 09:16:24'),
(21, 2, 'DWM', '1', 5, '', '', '2025-08-30 09:49:04'),
(22, 2, 'DWM', '2', 1, '', '', '2025-08-30 09:49:04'),
(23, 2, 'DWM', '3', 1, '', '', '2025-08-30 09:49:04'),
(24, 2, 'DWM', '4', 1, '', '', '2025-08-30 09:49:04'),
(25, 2, 'DWM', '5', 1, '', '', '2025-08-30 09:49:04'),
(26, 2, 'DWM', '6', 1, '', '', '2025-08-30 09:49:04'),
(27, 2, 'DWM', '7', 1, '', '', '2025-08-30 09:49:05'),
(28, 2, 'DWM', '8', 1, '', '', '2025-08-30 09:49:05'),
(29, 2, 'DWM', '9', 1, '', '', '2025-08-30 09:49:05'),
(30, 2, 'DWM', '10', 1, '', '', '2025-08-30 09:49:05'),
(31, 3, 'LAYOUT', '1', 1, '', '', '2025-08-30 10:09:45'),
(32, 3, 'LAYOUT', '2', 1, '', '', '2025-08-30 10:09:45'),
(33, 3, 'LAYOUT', '3', 1, '', '', '2025-08-30 10:09:46'),
(34, 3, 'LAYOUT', '4', 1, '', '', '2025-08-30 10:09:46'),
(35, 3, 'LAYOUT', '5', 1, '', '', '2025-08-30 10:09:46'),
(36, 3, 'LAYOUT', '6', 1, '', '', '2025-08-30 10:09:46'),
(37, 3, 'LAYOUT', '7', 1, '', '', '2025-08-30 10:09:46'),
(38, 3, 'LAYOUT', '8', 1, '', '', '2025-08-30 10:09:46'),
(39, 3, 'LAYOUT', '9', 1, '', '', '2025-08-30 10:09:46'),
(40, 3, 'LAYOUT', '10', 1, '', 'uploads/3_Nithin_R/layout/q10/20250830_120945_68b2cde9c65f6.jpeg', '2025-08-30 10:09:46'),
(41, 3, 'LAYOUT', '1_1', 2, '', '', '2025-08-30 10:10:24'),
(42, 3, 'LAYOUT', '2_1', 2, '', '', '2025-08-30 10:10:24'),
(43, 3, 'LAYOUT', '3_1', 2, '', '', '2025-08-30 10:10:24'),
(44, 3, 'LAYOUT', '4_1', 2, '', '', '2025-08-30 10:10:24'),
(45, 3, 'LAYOUT', '5_1', 2, '', '', '2025-08-30 10:10:25'),
(46, 3, 'LAYOUT', '6_1', 2, '', '', '2025-08-30 10:10:25'),
(47, 3, 'LAYOUT', '7_1', 2, '', '', '2025-08-30 10:10:25'),
(48, 3, 'LAYOUT', '8_1', 2, '', '', '2025-08-30 10:10:25'),
(49, 3, 'LAYOUT', '9_1', 2, '', '', '2025-08-30 10:10:25'),
(50, 3, 'LAYOUT', '10_1', 2, '', 'uploads/3_Nithin_R/layout/q10_1/20250830_121024_68b2ce10ae9c8.jpeg', '2025-08-30 10:10:25'),
(51, 4, 'QUALITY', '1', 1, '', '', '2025-08-30 10:27:06'),
(52, 4, 'QUALITY', '2', 1, '', '', '2025-08-30 10:27:06'),
(53, 4, 'QUALITY', '3', 1, '', '', '2025-08-30 10:27:06'),
(54, 4, 'QUALITY', '4', 2, '', '', '2025-08-30 10:27:06'),
(55, 4, 'QUALITY', '5', 3, '', '', '2025-08-30 10:27:06'),
(56, 4, 'QUALITY', '6', 5, '', '', '2025-08-30 10:27:07'),
(57, 4, 'QUALITY', '7', 0, '', '', '2025-08-30 10:27:07'),
(58, 4, 'QUALITY', '8', 5, '', '', '2025-08-30 10:27:07'),
(59, 4, 'QUALITY', '9', 3, '', '', '2025-08-30 10:27:07'),
(60, 4, 'QUALITY', '10', 3, '', '', '2025-08-30 10:27:07'),
(61, 5, 'HRMS', '1', 1, '', '', '2025-08-30 10:31:27'),
(62, 5, 'HRMS', '2', 4, '', '', '2025-08-30 10:31:27'),
(63, 5, 'HRMS', '3', 5, '', '', '2025-08-30 10:31:27'),
(64, 5, 'HRMS', '4', 4, '', '', '2025-08-30 10:31:27'),
(65, 5, 'HRMS', '5', 2, '', '', '2025-08-30 10:31:27'),
(66, 5, 'HRMS', '6', 5, '', '', '2025-08-30 10:31:27'),
(67, 5, 'HRMS', '7', 3, '', '', '2025-08-30 10:31:28'),
(68, 5, 'HRMS', '8', 2, '', '', '2025-08-30 10:31:28'),
(69, 5, 'HRMS', '9', 0, '', '', '2025-08-30 10:31:28'),
(70, 5, 'HRMS', '10', 0, '', '', '2025-08-30 10:31:28'),
(71, 6, 'PPC', '1', 5, '', '', '2025-08-30 10:35:07'),
(72, 6, 'PPC', '2', 4, '', '', '2025-08-30 10:35:07'),
(73, 6, 'PPC', '3', 3, '', '', '2025-08-30 10:35:07'),
(74, 6, 'PPC', '4', 5, '', '', '2025-08-30 10:35:07'),
(75, 6, 'PPC', '5', 3, '', '', '2025-08-30 10:35:07'),
(76, 6, 'PPC', '6', 5, '', '', '2025-08-30 10:35:07'),
(77, 6, 'PPC', '7', 5, '', '', '2025-08-30 10:35:07'),
(78, 6, 'PPC', '8', 1, '', '', '2025-08-30 10:35:07'),
(79, 6, 'PPC', '9', 4, '', '', '2025-08-30 10:35:07'),
(80, 6, 'PPC', '10', 4, '', '', '2025-08-30 10:35:07');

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
(1, 1, 'dsvsdv', 'dsvdsv', 'vsdvsdv', ' xcadc', 'cacasc', 'casasc', 'cascasc', 'casca', 'scsacasc', 'cascsac', 'ascasxZ', 'acSACSAC', 'CASCSAC', 'CASCSAC', 'CASCSACA', 'CASCASC', 'ASCSACSAC', 'ASVBS', '2025-08-30 09:14:44'),
(2, 2, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-30 09:48:34'),
(3, 3, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-30 10:08:51'),
(4, 4, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-30 10:26:41'),
(5, 5, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-30 10:30:46');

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
(1, 1, 'DWM', 1, 'vefvefverv', '2025-08-30 09:15:28'),
(2, 1, 'DWM', 2, 'fwefvewvw', '2025-08-30 09:16:23'),
(3, 2, 'DWM', 1, 'vdsvdsvsd', '2025-08-30 09:49:04'),
(4, 3, 'LAYOUT', 1, 'vsdvsdv', '2025-08-30 10:09:45'),
(5, 3, 'LAYOUT', 2, 'vsdvsdv', '2025-08-30 10:10:24');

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
(1, 'LOUBE', 'Bengaluru', '2025-08-30', 'Nithin R', 'SWE', '2025-08-30 09:16:24', 1),
(2, 'LOUBE', '', '2025-08-30', 'Nithin R', '', '2025-08-30 09:49:05', 1),
(3, 'LOUBE', '', '2025-08-30', 'Nithin R', '', NULL, 1),
(4, 'LOUBE', '', '2025-08-30', 'Nithin R', '', '2025-08-30 10:27:07', 1),
(5, 'LOUBE', '', '2025-08-30', 'Nithin R', '', '2025-08-30 10:31:28', 1),
(6, 'LOUBE', '', '2025-08-30', 'Nithin R', '', '2025-08-30 10:35:08', 1);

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
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  ADD PRIMARY KEY (`id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `general_details`
--
ALTER TABLE `general_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
