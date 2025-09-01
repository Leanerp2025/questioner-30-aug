-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 01, 2025 at 01:38 PM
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
(71, 6, 'PPC', '1', 2, '', '', '2025-08-30 10:35:07'),
(72, 6, 'PPC', '2', 4, '', '', '2025-08-30 10:35:07'),
(73, 6, 'PPC', '3', 3, '', '', '2025-08-30 10:35:07'),
(74, 6, 'PPC', '4', 5, '', '', '2025-08-30 10:35:07'),
(75, 6, 'PPC', '5', 3, '', '', '2025-08-30 10:35:07'),
(76, 6, 'PPC', '6', 5, '', '', '2025-08-30 10:35:07'),
(77, 6, 'PPC', '7', 5, '', '', '2025-08-30 10:35:07'),
(78, 6, 'PPC', '8', 1, '', '', '2025-08-30 10:35:07'),
(79, 6, 'PPC', '9', 4, '', '', '2025-08-30 10:35:07'),
(80, 6, 'PPC', '10', 4, '', '', '2025-08-30 10:35:07'),
(81, 7, 'DWM', '0', NULL, '', '', '2025-08-30 11:38:26'),
(82, 7, 'DWM', '1', 4, '', 'uploads/7_Narender/dwm/q1/20250830_133826_68b2e2b295e9c.jpeg', '2025-08-30 11:38:26'),
(83, 7, 'DWM', '2', 3, '', '', '2025-08-30 11:38:26'),
(84, 7, 'DWM', '3', 4, '', '', '2025-08-30 11:38:26'),
(85, 7, 'DWM', '4', 3, '', '', '2025-08-30 11:38:26'),
(86, 7, 'DWM', '5', 4, '', '', '2025-08-30 11:38:26'),
(87, 7, 'DWM', '6', 3, '', '', '2025-08-30 11:38:27'),
(88, 7, 'DWM', '7', 4, '', '', '2025-08-30 11:38:27'),
(89, 7, 'DWM', '8', 3, '', '', '2025-08-30 11:38:27'),
(90, 7, 'DWM', '9', 4, '', '', '2025-08-30 11:38:27'),
(91, 7, 'DWM', '10', 3, '', '', '2025-08-30 11:38:27'),
(92, 7, 'HRMS', '0', NULL, '', '', '2025-08-30 11:39:11'),
(93, 7, 'HRMS', '1', 5, '', '', '2025-08-30 11:39:11'),
(94, 7, 'HRMS', '2', 5, '', '', '2025-08-30 11:39:11'),
(95, 7, 'HRMS', '3', 5, '', '', '2025-08-30 11:39:11'),
(96, 7, 'HRMS', '4', 5, '', '', '2025-08-30 11:39:11'),
(97, 7, 'HRMS', '5', 5, '', '', '2025-08-30 11:39:11'),
(98, 7, 'HRMS', '6', 5, '', '', '2025-08-30 11:39:12'),
(99, 7, 'HRMS', '7', 5, '', '', '2025-08-30 11:39:12'),
(100, 7, 'HRMS', '8', 5, '', '', '2025-08-30 11:39:12'),
(101, 7, 'HRMS', '9', 5, '', '', '2025-08-30 11:39:12'),
(102, 7, 'HRMS', '10', 5, '', '', '2025-08-30 11:39:12'),
(103, 7, 'PPC', '1', 2, '', '', '2025-08-30 11:40:35'),
(104, 7, 'PPC', '2', 2, '', '', '2025-08-30 11:40:35'),
(105, 7, 'PPC', '3', 2, '', '', '2025-08-30 11:40:35'),
(106, 7, 'PPC', '4', 2, '', '', '2025-08-30 11:40:35'),
(107, 7, 'PPC', '5', 2, '', '', '2025-08-30 11:40:35'),
(108, 7, 'PPC', '6', 2, '', '', '2025-08-30 11:40:35'),
(109, 7, 'PPC', '7', 2, '', '', '2025-08-30 11:40:35'),
(110, 7, 'PPC', '8', 2, '', '', '2025-08-30 11:40:36'),
(111, 7, 'PPC', '9', 0, '', '', '2025-08-30 11:40:36'),
(112, 7, 'PPC', '10', 0, '', '', '2025-08-30 11:40:36'),
(113, 7, 'DWM', '1_1', 1, '', '', '2025-08-30 11:43:47'),
(114, 7, 'DWM', '2_1', 1, '', '', '2025-08-30 11:43:47'),
(115, 7, 'DWM', '3_1', 1, '', '', '2025-08-30 11:43:47'),
(116, 7, 'DWM', '4_1', 1, '', '', '2025-08-30 11:43:47'),
(117, 7, 'DWM', '5_1', 1, '', '', '2025-08-30 11:43:47'),
(118, 7, 'DWM', '6_1', 1, '', '', '2025-08-30 11:43:47'),
(119, 7, 'DWM', '7_1', 1, '', '', '2025-08-30 11:43:47'),
(120, 7, 'DWM', '8_1', 1, '', '', '2025-08-30 11:43:47'),
(121, 7, 'DWM', '9_1', 1, '', '', '2025-08-30 11:43:47'),
(122, 7, 'DWM', '10_1', 1, '', '', '2025-08-30 11:43:47'),
(123, 8, 'QUALITY', '1', 1, '', '', '2025-09-01 06:23:28'),
(124, 8, 'QUALITY', '2', 1, '', '', '2025-09-01 06:23:28'),
(125, 8, 'QUALITY', '3', 1, '', '', '2025-09-01 06:23:28'),
(126, 8, 'QUALITY', '4', 1, '', '', '2025-09-01 06:23:28'),
(127, 8, 'QUALITY', '5', 1, '', '', '2025-09-01 06:23:28'),
(128, 8, 'QUALITY', '6', 1, '', '', '2025-09-01 06:23:28'),
(129, 8, 'QUALITY', '7', 1, '', '', '2025-09-01 06:23:28'),
(130, 8, 'QUALITY', '8', 1, '', '', '2025-09-01 06:23:28'),
(131, 8, 'QUALITY', '9', 1, '', '', '2025-09-01 06:23:28'),
(132, 8, 'QUALITY', '10', 5, '', '', '2025-09-01 06:23:28'),
(133, 8, 'QUALITY', '1_1', 5, '', '', '2025-09-01 06:23:59'),
(134, 8, 'QUALITY', '2_1', 5, '', '', '2025-09-01 06:23:59'),
(135, 8, 'QUALITY', '3_1', 5, '', '', '2025-09-01 06:23:59'),
(136, 8, 'QUALITY', '4_1', 5, '', '', '2025-09-01 06:23:59'),
(137, 8, 'QUALITY', '5_1', 5, '', '', '2025-09-01 06:24:00'),
(138, 8, 'QUALITY', '6_1', 5, '', '', '2025-09-01 06:24:00'),
(139, 8, 'QUALITY', '7_1', 5, '', '', '2025-09-01 06:24:00'),
(140, 8, 'QUALITY', '8_1', 5, '', '', '2025-09-01 06:24:00'),
(141, 8, 'QUALITY', '9_1', 5, '', '', '2025-09-01 06:24:00'),
(142, 8, 'QUALITY', '10_1', 0, '', '', '2025-09-01 06:24:00'),
(143, 9, 'DWM', '1', 1, '', '', '2025-09-01 09:18:38'),
(144, 9, 'DWM', '2', 2, '', '', '2025-09-01 09:18:38'),
(145, 9, 'DWM', '3', 2, '', '', '2025-09-01 09:18:38'),
(146, 9, 'DWM', '4', 3, '', '', '2025-09-01 09:18:38'),
(147, 9, 'DWM', '5', 5, '', '', '2025-09-01 09:18:38'),
(148, 9, 'DWM', '6', 4, '', '', '2025-09-01 09:18:38'),
(149, 9, 'DWM', '7', 4, '', '', '2025-09-01 09:18:38'),
(150, 9, 'DWM', '8', 3, '', '', '2025-09-01 09:18:38'),
(151, 9, 'DWM', '9', 4, '', '', '2025-09-01 09:18:38'),
(152, 9, 'DWM', '10', 2, '', '', '2025-09-01 09:18:38');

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
(5, 5, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2025-08-30 10:30:46'),
(6, 7, NULL, '500', '4', 'Stamping', NULL, '450', '24', '12', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'CRM, Accounts, Dispatch management', '2025-08-30 11:37:23');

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
(5, 3, 'LAYOUT', 2, 'vsdvsdv', '2025-08-30 10:10:24'),
(6, 8, 'QUALITY', 1, 'D1', '2025-09-01 06:23:28'),
(7, 8, 'QUALITY', 2, 'D2', '2025-09-01 06:23:59'),
(8, 9, 'DWM', 1, 'ABC', '2025-09-01 09:18:37');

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
(6, 'LOUBE', '', '2025-08-30', 'Nithin R', '', '2025-08-30 10:35:08', 1),
(7, 'Kapsons', 'punjab', '2025-07-17', 'Narender', 'MD', '2025-08-30 11:43:48', 1),
(8, 'LOUBE', '', '2025-09-01', 'Nithin R', 'SWE', '2025-09-01 06:24:00', 1),
(9, 'LOUBE', '', '2025-09-01', 'Nithin R, N2', 'SWE, Unknown', '2025-09-01 09:18:38', 1),
(10, '', '', '2025-09-01', '', '', '2025-09-01 10:26:22', 1);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=153;

--
-- AUTO_INCREMENT for table `general_details`
--
ALTER TABLE `general_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `section_descriptions`
--
ALTER TABLE `section_descriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
