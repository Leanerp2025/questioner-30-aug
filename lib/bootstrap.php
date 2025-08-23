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
			name VARCHAR(255) NULL,
			designation VARCHAR(255) NULL,
			submitted_at TIMESTAMP NULL,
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

	// Add name column if it doesn't exist.
	try {
		$pdo->query("SELECT name FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE submissions ADD name VARCHAR(255) NULL");
	}

	// Add designation column if it doesn't exist.
	try {
		$pdo->query("SELECT designation FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		$pdo->exec("ALTER TABLE submissions ADD designation VARCHAR(255) NULL");
	}

	// Update submitted_at column to allow NULL if it has DEFAULT CURRENT_TIMESTAMP
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'submitted_at'");
		if ($res->rowCount() > 0) {
			$columnInfo = $res->fetch(PDO::FETCH_ASSOC);
			if (strpos($columnInfo['Default'], 'CURRENT_TIMESTAMP') !== false) {
				$pdo->exec("ALTER TABLE submissions MODIFY submitted_at TIMESTAMP NULL");
			}
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
	}

	// Ensure submitted_at column exists and has correct type
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'submitted_at'");
		if ($res->rowCount() == 0) {
			$pdo->exec("ALTER TABLE submissions ADD submitted_at TIMESTAMP NULL");
		} else {
			$columnInfo = $res->fetch(PDO::FETCH_ASSOC);
			if ($columnInfo['Type'] !== 'timestamp') {
				$pdo->exec("ALTER TABLE submissions MODIFY submitted_at TIMESTAMP NULL");
			}
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
	}

	// Drop meeting_members column if it exists
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'meeting_members'");
		if ($res->rowCount() > 0) {
			$pdo->exec("ALTER TABLE submissions DROP COLUMN meeting_members");
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
	}

	// Drop general_details column from submissions if it exists
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `submissions` LIKE 'general_details'");
		if ($res->rowCount() > 0) {
			$pdo->exec("ALTER TABLE submissions DROP COLUMN general_details");
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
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


	// Drop description column from answers if it exists (moved to section_descriptions table)
	try {
		$res = $pdo->query("SHOW COLUMNS FROM `answers` LIKE 'description'");
		if ($res->rowCount() > 0) {
			$pdo->exec("ALTER TABLE answers DROP COLUMN description");
		}
	} catch (PDOException $e) {
		// Ignore if table doesn't exist yet, it will be created correctly.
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

	// Ensure 'id' column exists in answers table
	try {
		$col = $pdo->query("SHOW COLUMNS FROM `answers` LIKE 'id'")->fetch();
		if (!$col) {
			try {
				$pdo->exec("ALTER TABLE answers ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
			} catch (PDOException $inner) {
				// If primary key already exists, drop it and add 'id'
				if (strpos($inner->getMessage(), 'Multiple primary key defined') !== false) {
					try {
						$pdo->exec("ALTER TABLE answers DROP PRIMARY KEY");
						$pdo->exec("ALTER TABLE answers ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
					} catch (PDOException $inner2) {
						error_log("Could not add id column after dropping primary key: " . $inner2->getMessage());
					}
				} else {
					error_log("Could not add id column to answers table: " . $inner->getMessage());
				}
			}
		}
	} catch (PDOException $e) {
		error_log("Error checking id column in answers table: " . $e->getMessage());
	}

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

	$pdo->exec(
		"CREATE TABLE IF NOT EXISTS general_details (
			id INT AUTO_INCREMENT PRIMARY KEY,
			submission_id INT NOT NULL,
			company_name TEXT NULL,
			annual_turnover TEXT NULL,
			number_of_units TEXT NULL,
			company_type TEXT NULL,
			plant_capacity TEXT NULL,
			total_manpower TEXT NULL,
			operating_hours TEXT NULL,
			number_of_dept TEXT NULL,
			ot_policy TEXT NULL,
			incentive_policy TEXT NULL,
			vision TEXT NULL,
			mission TEXT NULL,
			major_customers TEXT NULL,
			major_products TEXT NULL,
			required_improvements TEXT NULL,
			current_projects TEXT NULL,
			expansion_plan TEXT NULL,
			erp_usage TEXT NULL,
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
	);
}

// Automatically ensure schema on every load
ensure_schema();


