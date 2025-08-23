<?php

function db(): PDO {
	static $pdo = null;
	if ($pdo) return $pdo;
	$config = require __DIR__ . '/../config/db.php';
	try {
		$pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
		$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	} catch (PDOException $e) {
		// Try auto-create DB if missing
		if (strpos($e->getMessage(), 'Unknown database') !== false || strpos($e->getMessage(), '1049') !== false) {
			$pdoRoot = new PDO("mysql:host={$config['host']};charset=utf8mb4", $config['username'], $config['password']);
			$pdoRoot->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `{$config['dbname']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
			$pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
			$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		} else {
			throw $e;
		}
	}
	return $pdo;
}

function ensure_schema(): void {
	$pdo = db();
	$pdo->exec(
		"CREATE TABLE IF NOT EXISTS submissions (
			id INT AUTO_INCREMENT PRIMARY KEY,
			organization_name VARCHAR(255) NOT NULL,
			location VARCHAR(255) NULL,
			assessment_date DATE NOT NULL,
			meeting_members TEXT NULL,
			general_details TEXT NULL,
			submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			finalized TINYINT(1) DEFAULT 0
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
	);

	// --- Schema migration ---

	// Add finalized column if it doesn't exist.
	try {
		$pdo->query("SELECT finalized FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE submissions ADD finalized TINYINT(1) DEFAULT 0");
	}

	// Add meeting_members column if it doesn't exist.
	try {
		$pdo->query("SELECT meeting_members FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE submissions ADD meeting_members TEXT NULL");
	}

	// Add the general_details column if it doesn't exist.
	try {
		$pdo->query("SELECT general_details FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE submissions ADD general_details TEXT NULL");
	}

	// Drop old columns if they exist
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'member_name'");
		if ($res->rowCount() > 0) {
			$pdo->exec("ALTER TABLE submissions DROP COLUMN member_name");
		}
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'member_designation'");
		if ($res->rowCount() > 0) {
			$pdo->exec("ALTER TABLE submissions DROP COLUMN member_designation");
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
	}


	// Add the new description column to answers if it doesn't exist.
	try {
		$pdo->query("SELECT description FROM answers LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE answers ADD description TEXT NULL");
	}

	$pdo->exec(
		"CREATE TABLE IF NOT EXISTS answers (
			id INT AUTO_INCREMENT PRIMARY KEY,
			submission_id INT NOT NULL,
			section_name VARCHAR(32) NOT NULL,
			question_number VARCHAR(16) NOT NULL,
			rating TINYINT NULL,
			remarks TEXT NULL,
			image_path TEXT NULL,
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			INDEX idx_submission (submission_id),
			FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
	);

	$pdo->exec(
		"CREATE TABLE IF NOT EXISTS section_descriptions (
			id INT AUTO_INCREMENT PRIMARY KEY,
			submission_id INT NOT NULL,
			section_name VARCHAR(32) NOT NULL,
			fill_number INT NOT NULL,
			description TEXT NULL,
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
	);
}

// Automatically ensure schema on every load
ensure_schema();


