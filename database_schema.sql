-- Database Schema for Business Excellence Assessment System
-- Run this SQL to recreate your deleted database

-- Create the database
CREATE DATABASE IF NOT EXISTS `db_as` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_as`;

-- Table: submissions
CREATE TABLE IF NOT EXISTS `submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `organization_name` VARCHAR(255) NOT NULL,
    `location` VARCHAR(255) NULL,
    `assessment_date` DATE NOT NULL,
    `name` VARCHAR(255) NULL,
    `designation` VARCHAR(255) NULL,
    `submitted_at` TIMESTAMP NULL,
    `finalized` TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: answers
CREATE TABLE IF NOT EXISTS `answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` INT NOT NULL,
    `section_name` VARCHAR(32) NOT NULL,
    `question_number` VARCHAR(16) NOT NULL,
    `rating` TINYINT NULL,
    `remarks` TEXT NULL,
    `image_path` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_submission` (`submission_id`),
    FOREIGN KEY (`submission_id`) REFERENCES `submissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: section_descriptions
CREATE TABLE IF NOT EXISTS `section_descriptions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` INT NOT NULL,
    `section_name` VARCHAR(32) NOT NULL,
    `fill_number` INT NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`submission_id`) REFERENCES `submissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: general_details
CREATE TABLE IF NOT EXISTS `general_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `submission_id` INT NOT NULL,
    `company_name` TEXT NULL,
    `annual_turnover` TEXT NULL,
    `number_of_units` TEXT NULL,
    `company_type` TEXT NULL,
    `plant_capacity` TEXT NULL,
    `total_manpower` TEXT NULL,
    `operating_hours` TEXT NULL,
    `number_of_dept` TEXT NULL,
    `ot_policy` TEXT NULL,
    `incentive_policy` TEXT NULL,
    `vision` TEXT NULL,
    `mission` TEXT NULL,
    `major_customers` TEXT NULL,
    `major_products` TEXT NULL,
    `required_improvements` TEXT NULL,
    `current_projects` TEXT NULL,
    `expansion_plan` TEXT NULL,
    `erp_usage` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`submission_id`) REFERENCES `submissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample data (optional - remove if you don't want sample data)
-- Sample submission
INSERT INTO `submissions` (`organization_name`, `location`, `assessment_date`, `name`, `designation`, `submitted_at`, `finalized`) 
VALUES ('Sample Company', 'Sample Location', '2024-01-01', 'John Doe', 'Manager', NOW(), 1);

-- Sample general details
INSERT INTO `general_details` (`submission_id`, `company_name`, `annual_turnover`, `number_of_units`, `company_type`, `plant_capacity`, `total_manpower`, `operating_hours`, `number_of_dept`, `ot_policy`, `incentive_policy`, `vision`, `mission`, `major_customers`, `major_products`, `required_improvements`, `current_projects`, `expansion_plan`, `erp_usage`) 
VALUES (1, 'Sample Company Ltd', '10M USD', '2', 'Manufacturing', '1000 units/day', '50', '8 hours', '5', 'Standard OT policy', 'Performance based', 'To be the best', 'Excellence in operations', 'Major retailers', 'Consumer products', 'Process improvement', 'Quality enhancement', 'Capacity expansion', 'SAP ERP');

-- Sample section description
INSERT INTO `section_descriptions` (`submission_id`, `section_name`, `fill_number`, `description`) 
VALUES (1, 'DWM', 1, 'Design, Work, and Maintenance section assessment');

-- Sample answers
INSERT INTO `answers` (`submission_id`, `section_name`, `question_number`, `rating`, `remarks`, `image_path`) 
VALUES 
(1, 'DWM', '1', 4, 'Good design practices observed', ''),
(1, 'DWM', '2', 3, 'Work procedures need improvement', ''),
(1, 'DWM', '3', 5, 'Excellent maintenance system', '');

-- Show the created tables
SHOW TABLES;

-- Show table structures
DESCRIBE submissions;
DESCRIBE answers;
DESCRIBE section_descriptions;
DESCRIBE general_details;
