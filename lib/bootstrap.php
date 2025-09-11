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
		$errorMessage = $e->getMessage() ?? '';
		if (is_string($errorMessage) && (strpos($errorMessage, 'Unknown database') !== false || strpos($errorMessage, '1049') !== false)) {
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
	
	// Create all tables first
	try {
		// First, check if the submissions table already exists
		$tableExists = false;
		try {
			$pdo->query("SELECT 1 FROM submissions LIMIT 1");
			$tableExists = true;
		} catch (PDOException $e) {
			$tableExists = false;
		}
		
		if (!$tableExists) {
			// Create the submissions table
			$result = $pdo->exec(
				"CREATE TABLE submissions (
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
			
			if ($result === false) {
				throw new Exception("CREATE TABLE submissions failed");
			}
			
			// Verify the table was created
			$pdo->query("SELECT 1 FROM submissions LIMIT 1");
		} else {
			// Table exists, just verify we can access it
			$pdo->query("SELECT 1 FROM submissions LIMIT 1");
		}
		
	} catch (PDOException $e) {
		error_log("Failed to create or access submissions table: " . $e->getMessage());
		throw new Exception("Failed to create or access submissions table: " . $e->getMessage());
	} catch (Exception $e) {
		error_log("Failed to create or access submissions table: " . $e->getMessage());
		throw $e;
	}

	try {
		// Check if answers table exists
		$tableExists = false;
		try {
			$pdo->query("SELECT 1 FROM answers LIMIT 1");
			$tableExists = true;
		} catch (PDOException $e) {
			$tableExists = false;
		}
		
		if (!$tableExists) {
			$pdo->exec(
				"CREATE TABLE answers (
					id INT AUTO_INCREMENT PRIMARY KEY,
					submission_id INT NOT NULL,
					section_name VARCHAR(32) NOT NULL,
					question_number VARCHAR(16) NOT NULL,
					rating TINYINT NULL,
					remarks TEXT NULL,
					image_path TEXT NULL,
					created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
					INDEX idx_submission (submission_id)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
			);
		}
	} catch (PDOException $e) {
		error_log("Failed to create answers table: " . $e->getMessage());
	}

	try {
		// Check if section_descriptions table exists
		$tableExists = false;
		try {
			$pdo->query("SELECT 1 FROM section_descriptions LIMIT 1");
			$tableExists = true;
		} catch (PDOException $e) {
			$tableExists = false;
		}
		
		if (!$tableExists) {
			$pdo->exec(
				"CREATE TABLE section_descriptions (
					id INT AUTO_INCREMENT PRIMARY KEY,
					submission_id INT NOT NULL,
					section_name VARCHAR(32) NOT NULL,
					fill_number INT NOT NULL,
					description TEXT NULL,
					created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
			);
		}
	} catch (PDOException $e) {
		error_log("Failed to create section_descriptions table: " . $e->getMessage());
	}

	try {
		// Check if general_details table exists
		$tableExists = false;
		try {
			$pdo->query("SELECT 1 FROM general_details LIMIT 1");
			$tableExists = true;
		} catch (PDOException $e) {
			$tableExists = false;
		}
		
		if (!$tableExists) {
			$pdo->exec(
				"CREATE TABLE general_details (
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
					created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
			);
		}
	} catch (PDOException $e) {
		error_log("Failed to create general_details table: " . $e->getMessage());
	}
    
    
    try {
        // Check if users table exists
        $tableExists = false;
        try {
            $pdo->query("SELECT 1 FROM users LIMIT 1");
            $tableExists = true;
        } catch (PDOException $e) {
            $tableExists = false;
        }

        if (!$tableExists) {
            $pdo->exec(
                "CREATE TABLE users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
            );
        }

        // Migrate existing schema from username->email if needed
        try {
            $pdo->query("SELECT email FROM users LIMIT 1");
        } catch (PDOException $e) {
            // email column missing → add it
            try { $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL"); } catch (PDOException $e2) {}
        }
        // Backfill email from username when empty
        try { $pdo->exec("UPDATE users SET email = username WHERE (email IS NULL OR email = '') AND username IS NOT NULL"); } catch (PDOException $e3) {}
        // Add unique index on email if missing
        try {
            $idx = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'idx_users_email'");
            if ($idx && $idx->rowCount() === 0) {
                try { $pdo->exec("ALTER TABLE users ADD UNIQUE INDEX idx_users_email (email)"); } catch (PDOException $e4) {}
            }
        } catch (PDOException $e5) {}
        // Make username column nullable to avoid NOT NULL constraint on insert (legacy)
        try { $pdo->exec("ALTER TABLE users MODIFY COLUMN username VARCHAR(255) NULL"); } catch (PDOException $e6) {}
        // Drop legacy username column if present (we now use email only)
        try {
            $col = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'username'");
            if ($col && $col->rowCount() > 0) {
                $pdo->exec("ALTER TABLE users DROP COLUMN username");
            }
        } catch (PDOException $e7) {}
        // Ensure column order: email before password for clarity
        try { $pdo->exec("ALTER TABLE users MODIFY COLUMN email VARCHAR(255) NOT NULL AFTER id"); } catch (PDOException $e8) {}
        try { $pdo->exec("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL AFTER email"); } catch (PDOException $e9) {}
    } catch (PDOException $e) {
        error_log("Failed to create/migrate users table: " . $e->getMessage());
    }

	// Verify that the submissions table definitely exists before proceeding
	try {
		$pdo->query("SELECT 1 FROM submissions LIMIT 1");
	} catch (PDOException $e) {
		error_log("Submissions table does not exist after creation attempts: " . $e->getMessage());
		throw new Exception("Submissions table could not be created or verified");
	}

	// --- Schema migration ---
	// Now that all tables exist, we can safely run migrations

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
			$defaultValue = $columnInfo['Default'] ?? '';
			if (is_string($defaultValue) && strpos($defaultValue, 'CURRENT_TIMESTAMP') !== false) {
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

	// Ensure 'id' column exists in answers table
	try {
		$col = $pdo->query("SHOW COLUMNS FROM `answers` LIKE 'id'")->fetch();
		if (!$col) {
			try {
				$pdo->exec("ALTER TABLE answers ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
			} catch (PDOException $inner) {
				// If primary key already exists, drop it and add 'id'
				$errorMessage = $inner->getMessage() ?? '';
				if (is_string($errorMessage) && strpos($errorMessage, 'Multiple primary key defined') !== false) {
					try {
						$pdo->exec("ALTER TABLE answers DROP PRIMARY KEY");
						$pdo->exec("ALTER TABLE answers ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
					} catch (PDOException $inner2) {
						error_log("Could not add id column after dropping primary key: " . $inner2->getMessage());
					}
				} else {
					error_log("Could not add id column to answers table: " . $errorMessage);
				}
			}
		}
	} catch (PDOException $e) {
		error_log("Error checking id column in answers table: " . $e->getMessage());
	}
}

// Automatically ensure schema on every load
ensure_schema();

session_start();

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function login(int $user_id): void {
    $_SESSION['user_id'] = $user_id;
}

function logout(): void {
    unset($_SESSION['user_id']);
    session_destroy();
}

function get_user_by_email(string $email) {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function create_user(string $email, string $password): void {
    $pdo = db();
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    // If legacy 'username' column exists, populate it with email for compatibility
    try {
        $col = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'username'");
        if ($col && $col->rowCount() > 0) {
            $stmt = $pdo->prepare("INSERT INTO users (email, password, username) VALUES (?, ?, ?)");
            $stmt->execute([$email, $hashed_password, $email]);
            return;
        }
    } catch (PDOException $e) {
        // fall through to email-only insert
    }
    $stmt = $pdo->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
    $stmt->execute([$email, $hashed_password]);
}



