<?php
// Start output buffering immediately to control all output
ob_start();

require_once __DIR__ . '/../lib/bootstrap.php';
ensure_schema();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BLOCK ANY VALIDATION ERRORS FROM OTHER FORMS
if (isset($_SESSION['errors']) && is_array($_SESSION['errors'])) {
    // Clear any validation errors that might be from other forms
    unset($_SESSION['errors']);
}

// Also clear any success messages that might interfere
if (isset($_SESSION['success'])) {
    unset($_SESSION['success']);
}

// Clear any potential redirect flags
unset($_SESSION['redirect_to_index']);
unset($_SESSION['assessment_complete']);

// IMPORTANT: Prevent any validation logic from other files
$_SESSION['form_processing'] = 'all_assessments';

// Function to intercept and block validation errors
function blockValidationErrors() {
    // This function will be called to prevent any validation errors
    return true;
}

// Set error handler to block validation errors
set_error_handler(function($severity, $message, $file, $line) {
    // Block any validation-related errors
    if (strpos($message, 'Organization Name is required') !== false ||
        strpos($message, 'Assessment Date is required') !== false ||
        strpos($message, 'Member Name is required') !== false) {
        return true; // Suppress these errors
    }
    return false; // Let other errors through
});

header('Content-Type: text/html; charset=utf-8');

// Prevent any redirects - ensure we stay on this page
if (isset($_GET['redirect']) && $_GET['redirect'] === 'index') {
    // If somehow redirected here, stay on this page
    header('Location: all_assessments.php');
    exit;
}

// STRICT FORM PROCESSING - Only process if this is our specific form
$isProcessingForm = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'all_assessments_edit') {
    $isProcessingForm = true;
    
    // Clear any potential error messages from other forms
    unset($_SESSION['errors']);
    unset($_SESSION['success']);
    
    // Additional validation - ensure this is really our form
    if (!isset($_POST['timestamp']) || !isset($_POST['stay_on_page'])) {
        $isProcessingForm = false;
    }
}

// Debug output to see what's happening
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['debug']) && $_GET['debug'] === '1') {
    echo '<div style="background:#fff3cd; border:1px solid #ffeaa7; padding:1em; margin:1em; border-radius:5px; color: #856404;">';
    echo '<h4>🔍 Form Submission Debug</h4>';
    echo '<p><strong>Request Method:</strong> ' . $_SERVER['REQUEST_METHOD'] . '</p>';
    echo '<p><strong>Form Type:</strong> ' . (isset($_POST['form_type']) ? htmlspecialchars($_POST['form_type']) : 'None') . '</p>';
    echo '<p><strong>Is Processing Form:</strong> ' . ($isProcessingForm ? 'Yes' : 'No') . '</p>';
    echo '<p><strong>POST Keys:</strong> ' . implode(', ', array_keys($_POST)) . '</p>';
    echo '</div>';
}

// Show PHP configuration warning if needed - ONLY when not processing form
if (!$isProcessingForm) {
    $totalVars = 0;
    if (isset($_POST['answers'])) $totalVars += count($_POST['answers']);
    if (isset($_POST['general_details'])) $totalVars += count($_POST['general_details']);
    if (isset($_POST['section_descriptions'])) $totalVars += count($_POST['section_descriptions']);

    if ($totalVars > 800) {
        echo '<div style="background:#fff3cd; border:1px solid #ffeaa7; padding:1em; margin:1em; border-radius:5px; color: #856404;">';
        echo '<h4>⚠️ Important: PHP Configuration Required</h4>';
        echo '<p><strong>Current form fields:</strong> ' . $totalVars . '</p>';
        echo '<p>To avoid "Input variables exceeded 1000" errors, you need to increase <code>max_input_vars</code> in your php.ini file:</p>';
        echo '<ol>';
        echo '<li>Find your php.ini file (usually in XAMPP/php/php.ini)</li>';
        echo '<li>Change: <code>max_input_vars = 1000</code> to <code>max_input_vars = ' . ($totalVars + 200) . '</code></li>';
        echo '<li>Restart your web server (Apache)</li>';
        echo '</ol>';
        echo '<p><strong>Recommended value:</strong> ' . ($totalVars + 200) . '</p>';
        echo '</div>';
    }
}

// Conditional debug for form processing only in debug mode
if ($isProcessingForm && isset($_GET['debug']) && $_GET['debug'] === '1') {
    echo '<div style="background:#f0f8ff; border:1px solid #0066cc; padding:1em; margin:1em; border-radius:5px;">';
    echo '<h4>🔍 Debug: POST Data Received</h4>';
    echo '<p><strong>Form Type:</strong> ' . htmlspecialchars($_POST['form_type']) . '</p>';
    echo '<p><strong>Total Variables:</strong> ' . $totalVars . '</p>';
    echo '<p><strong>POST Keys:</strong> ' . implode(', ', array_keys($_POST)) . '</p>';
    if (isset($_POST['answers'])) {
        echo '<p><strong>Answers:</strong> ' . count($_POST['answers']) . ' answers to update</p>';
        
        // Show detailed answer data
        echo '<div style="background:#fff; border:1px solid #ddd; padding:1em; margin:1em; border-radius:4px; max-height:200px; overflow:auto;">';
        echo '<h5>📋 Detailed Answer Data:</h5>';
        foreach ($_POST['answers'] as $id => $data) {
            echo '<div style="border-bottom:1px solid #eee; padding:0.5em;">';
            echo '<strong>Answer ID ' . $id . ':</strong><br>';
            echo '&nbsp;&nbsp;Rating: "' . (isset($data['rating']) ? htmlspecialchars($data['rating']) : 'NOT SET') . '"<br>';
            echo '&nbsp;&nbsp;Remarks: "' . (isset($data['remarks']) ? htmlspecialchars($data['remarks']) : 'NOT SET') . '"<br>';
            echo '</div>';
        }
        echo '</div>';
    }
    if (isset($_POST['general_details'])) {
        echo '<p><strong>General Details:</strong> ' . count($_POST['general_details']) . ' submissions to update</p>';
    }
    if (isset($_POST['section_descriptions'])) {
        echo '<p><strong>Section Descriptions:</strong> ' . count($_POST['section_descriptions']) . ' descriptions to update</p>';
    }
    echo '</div>';
}

// Debug information (can be removed in production) - ONLY when not processing form
$debug_mode = isset($_GET['debug']) && $_GET['debug'] == '1';
if ($debug_mode && !$isProcessingForm) {
    try {
        $pdo = db();
        echo '<div style="background:#f0f8ff; border:1px solid #0066cc; padding:1em; margin:1em; border-radius:5px;">';
        echo '<h4>🔍 Debug Information</h4>';
        echo '<p style="margin:0.5em 0; color:#0066cc;"><strong>Note:</strong> The "Data Summary" box was removed because it was showing incorrect counts. ';
        echo 'Now the system only shows sections that actually have content (non-empty descriptions/details).</p>';
        
        // Check tables
        $tables = ['submissions', 'answers', 'section_descriptions', 'general_details'];
        foreach ($tables as $table) {
            $result = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $result->rowCount() > 0;
            echo "<strong>$table:</strong> " . ($exists ? '✅ Exists' : '❌ Missing') . '<br>';
            
            if ($exists) {
                $count = $pdo->query("SELECT COUNT(*) as count FROM $table")->fetch(PDO::FETCH_ASSOC)['count'];
                echo "&nbsp;&nbsp;&nbsp;&nbsp;Records: $count<br>";
            }
        }
        
        // Check section_descriptions structure
        $result = $pdo->query("SHOW COLUMNS FROM section_descriptions");
        if ($result->rowCount() > 0) {
            echo '<br><strong>section_descriptions columns:</strong><br>';
            while ($col = $result->fetch(PDO::FETCH_ASSOC)) {
                echo "&nbsp;&nbsp;&nbsp;&nbsp;{$col['Field']} ({$col['Type']})<br>";
            }
        }
        
        // Check general_details structure
        $result = $pdo->query("SHOW COLUMNS FROM general_details");
        if ($result->rowCount() > 0) {
            echo '<br><strong>general_details columns:</strong><br>';
            while ($col = $result->fetch(PDO::FETCH_ASSOC)) {
                echo "&nbsp;&nbsp;&nbsp;&nbsp;{$col['Field']} ({$col['Type']})<br>";
            }
        }
        
        // Show sample data from each table
        echo '<br><strong>Sample Data:</strong><br>';
        $sampleSubs = $pdo->query("SELECT id, organization_name FROM submissions LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($sampleSubs as $sample) {
            echo "<br><strong>Submission ID {$sample['id']} ({$sample['organization_name']}):</strong><br>";
            
            // Check general_details
            $gdSample = $pdo->prepare("SELECT * FROM general_details WHERE submission_id = ?");
            $gdSample->execute([$sample['id']]);
            $gdData = $gdSample->fetch(PDO::FETCH_ASSOC);
            if ($gdData) {
                echo "&nbsp;&nbsp;&nbsp;&nbsp;✅ general_details: Found record<br>";
                $hasContent = false;
                foreach ($gdData as $key => $value) {
                    if ($key !== 'id' && $key !== 'submission_id' && $key !== 'created_at' && !empty(trim($value))) {
                        $hasContent = true;
                        echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{$key}: " . substr(trim($value), 0, 50) . (strlen(trim($value)) > 50 ? '...' : '') . "<br>";
                    }
                }
                if (!$hasContent) {
                    echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;⚠️ All fields are empty or NULL<br>";
                }
            } else {
                echo "&nbsp;&nbsp;&nbsp;&nbsp;❌ general_details: No record found<br>";
            }
            
            // Check section_descriptions
            $sdSample = $pdo->prepare("SELECT COUNT(*) as count FROM section_descriptions WHERE submission_id = ?");
            $sdSample->execute([$sample['id']]);
            $sdCount = $sdSample->fetch(PDO::FETCH_ASSOC)['count'];
            echo "&nbsp;&nbsp;&nbsp;&nbsp;📝 section_descriptions: {$sdCount} records<br>";
        }
        
        echo '</div>';
    } catch (Exception $e) {
        echo '<div style="background:#ffe6e6; border:1px solid #cc0000; padding:1em; margin:1em; border-radius:5px;">';
        echo '<strong>Debug Error:</strong> ' . htmlspecialchars($e->getMessage());
        echo '</div>';
    }
} else {
    // Debug mode is not active - no tip message needed
}

try {
    $pdo = db();
    $submissions = $pdo->query("SELECT * FROM submissions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    if (!$submissions) {
        echo '<div style="padding:1em;">No assessments found.</div>';
        exit;
    }
    
    // Add POST handling to update answers
    if ($isProcessingForm && isset($_POST['answers'])) {
        // Debug: Log that we're processing answers
        error_log("Processing answers update - " . count($_POST['answers']) . " answers");
        try {
            $pdo = db();
            ensure_schema();
            
            echo '<div style="background:#e8f5e8; border:1px solid #4caf50; padding:1em; margin:1em; border-radius:5px; color: #2e7d32;">';
            echo '<strong>🔍 Processing Answers Update:</strong><br>';
            echo 'Total answers to process: ' . count($_POST['answers']) . '<br>';
            echo '</div>';
            
            $update = $pdo->prepare("UPDATE answers SET rating = ?, remarks = ? WHERE id = ?");
            $updatedCount = 0;
            $errorCount = 0;
            
            foreach ($_POST['answers'] as $id => $data) {
                // Ensure we have valid data and ID
                if (!is_numeric($id) || !is_array($data)) {
                    continue; // Skip invalid entries
                }
                
                // Debug: Show what ID we're processing
                if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                    echo '<div style="background:#e3f2fd; border:1px solid #2196f3; padding:0.5em; margin:0.5em; border-radius:4px; color:#1976d2; font-size:12px;">';
                    echo '<strong>🔍 Processing Answer ID:</strong> ' . $id . ' (Type: ' . gettype($id) . ')<br>';
                    echo '<strong>Data:</strong> ' . print_r($data, true);
                    echo '</div>';
                }
                
                // Additional validation: Check if this answer ID actually exists in the database
                $checkStmt = $pdo->prepare("SELECT id FROM answers WHERE id = ?");
                $checkStmt->execute([$id]);
                if ($checkStmt->rowCount() == 0) {
                    echo '<div style="background:#fff3cd; border:1px solid #ffeaa7; padding:0.5em; margin:0.5em; border-radius:4px; color:#856404; font-size:12px;">';
                    echo '<strong>⚠️ Skipping Answer ID ' . $id . ':</strong> This ID does not exist in the database.';
                    echo '</div>';
                    continue; // Skip non-existent answer IDs
                }
                
                // Get rating value - handle both empty string and null cases
                $rating = null;
                if (isset($data['rating']) && $data['rating'] !== '' && $data['rating'] !== null) {
                    $rating = (int)$data['rating'];
                }
                
                // Get remarks value
                $remarks = isset($data['remarks']) ? (string)$data['remarks'] : '';
                
                // Validate rating range (0-5)
                if ($rating !== null && ($rating < 0 || $rating > 5)) {
                    $rating = null; // Reset invalid rating
                }
                
                try {
                    // Debug output for each update
                    echo '<div style="background:#f8f9fa; border:1px solid #dee2e6; padding:0.5em; margin:0.5em; border-radius:4px; font-size:12px;">';
                    echo '<strong>Updating Answer ID:</strong> ' . $id . '<br>';
                    echo '<strong>Rating:</strong> ' . ($rating !== null ? $rating : 'NULL') . '<br>';
                    echo '<strong>Remarks:</strong> ' . htmlspecialchars($remarks) . '<br>';
                    echo '<strong>SQL:</strong> UPDATE answers SET rating = ' . ($rating !== null ? $rating : 'NULL') . ', remarks = "' . htmlspecialchars($remarks) . '" WHERE id = ' . $id . '<br>';
                    echo '</div>';
                    
                    $update->execute([$rating, $remarks, $id]);
                    
                    // Verify the update actually happened
                    $verifyStmt = $pdo->prepare("SELECT rating, remarks FROM answers WHERE id = ?");
                    $verifyStmt->execute([$id]);
                    $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($verifyResult) {
                        echo '<div style="background:#d4edda; border:1px solid #c3e6cb; padding:0.3em; margin:0.3em; border-radius:4px; font-size:11px; color:#155724;">';
                        echo '<strong>✅ Verified Update:</strong> Rating=' . ($verifyResult['rating'] !== null ? $verifyResult['rating'] : 'NULL') . ', Remarks="' . htmlspecialchars($verifyResult['remarks']) . '"';
                        echo '</div>';
                    }
                    
                    $updatedCount++;
                } catch (Exception $e) {
                    // Log individual update errors but continue with others
                    error_log("Failed to update answer ID $id: " . $e->getMessage());
                    $errorCount++;
                    echo '<div style="background:#f8d7da; border:1px solid #f5c6cb; padding:0.5em; margin:0.5em; border-radius:4px; color:#721c24; font-size:12px;">';
                    echo '<strong>Error updating Answer ID ' . $id . ':</strong> ' . htmlspecialchars($e->getMessage());
                    echo '</div>';
                }
            }
            
            echo '<div style="padding:1em;color:green;font-weight:bold;background:#d4edda;border:1px solid #c3e6cb;border-radius:5px;margin:1em 0;">';
            echo '✅ Successfully updated ' . $updatedCount . ' out of ' . count($_POST['answers']) . ' answers!';
            if ($errorCount > 0) {
                echo '<br>⚠️ ' . $errorCount . ' answers had errors during update.';
            }
            echo '</div>';
        } catch (Exception $e) {
            echo '<div style="padding:1em;color:#721c24;font-weight:bold;background:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;margin:1em 0;">❌ Error updating answers: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    // Add POST handling to update general details
    if ($isProcessingForm && isset($_POST['general_details'])) {
        try {
            $pdo = db();
            ensure_schema();
            
            echo '<div style="background:#e8f5e8; border:1px solid #4caf50; padding:1em; margin:1em; border-radius:5px; color: #2e7d32;">';
            echo '<strong>🔍 Processing General Details Update:</strong><br>';
            echo 'Total general details to process: ' . count($_POST['general_details']) . '<br>';
            echo '</div>';
            
            $updatedCount = 0;
            foreach ($_POST['general_details'] as $submission_id => $data) {
                // Ensure we have valid submission ID and data
                if (!is_numeric($submission_id) || !is_array($data)) {
                    continue; // Skip invalid entries
                }
                
                // Define all expected fields with default values
                $fields = [
                    'company_name' => '',
                    'annual_turnover' => '',
                    'number_of_units' => '',
                    'company_type' => '',
                    'plant_capacity' => '',
                    'total_manpower' => '',
                    'operating_hours' => '',
                    'number_of_dept' => '',
                    'ot_policy' => '',
                    'incentive_policy' => '',
                    'vision' => '',
                    'mission' => '',
                    'major_customers' => '',
                    'major_products' => '',
                    'required_improvements' => '',
                    'current_projects' => '',
                    'expansion_plan' => '',
                    'erp_usage' => ''
                ];
                
                // Get values from POST data, using defaults if not set
                foreach ($fields as $field => $default) {
                    $fields[$field] = isset($data[$field]) ? (string)$data[$field] : $default;
                }
                
                // Check if there's any actual content to update
                $hasContent = false;
                foreach ($fields as $field => $value) {
                    if (!empty(trim($value))) {
                        $hasContent = true;
                        break;
                    }
                }
                
                // Skip this submission if no content was entered
                if (!$hasContent) {
                    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                        echo '<div style="background:#fff3cd; border:1px solid #ffeaa7; padding:0.5em; margin:0.5em; border-radius:4px; color:#856404; font-size:12px;">';
                        echo '<strong>⚠️ Skipping Submission ID ' . $submission_id . ':</strong> No content entered for general details.';
                        echo '</div>';
                    }
                    continue; // Skip submissions with no content
                }
                
                // Check if general details exist, if not create them
                $checkStmt = $pdo->prepare("SELECT id FROM general_details WHERE submission_id = ?");
                $checkStmt->execute([$submission_id]);
                
                if ($checkStmt->rowCount() > 0) {
                    // Update existing general details - only update fields with content
                    $updateFields = [];
                    $updateValues = [];
                    
                    foreach ($fields as $field => $value) {
                        if (!empty(trim($value))) {
                            $updateFields[] = "$field = ?";
                            $updateValues[] = $value;
                        }
                    }
                    
                    if (!empty($updateFields)) {
                        $updateValues[] = $submission_id; // Add submission_id for WHERE clause
                        $updateStmt = $pdo->prepare("UPDATE general_details SET " . implode(', ', $updateFields) . " WHERE submission_id = ?");
                        $updateStmt->execute($updateValues);
                        
                        if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                            echo '<div style="background:#d4edda; border:1px solid #c3e6cb; padding:0.5em; margin:0.5em; border-radius:4px; color:#155724; font-size:12px;">';
                            echo '<strong>✅ Updated Submission ID ' . $submission_id . ':</strong> Fields with content: ' . implode(', ', array_keys(array_filter($fields, function($v) { return !empty(trim($v)); })));
                            echo '</div>';
                        }
                    }
                } else {
                    // Insert new general details - only insert fields with content
                    $insertFields = ['submission_id'];
                    $insertValues = [$submission_id];
                    $placeholders = ['?'];
                    
                    foreach ($fields as $field => $value) {
                        if (!empty(trim($value))) {
                            $insertFields[] = $field;
                            $insertValues[] = $value;
                            $placeholders[] = '?';
                        }
                    }
                    
                    if (count($insertFields) > 1) { // More than just submission_id
                        $insertStmt = $pdo->prepare("INSERT INTO general_details (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")");
                        $insertStmt->execute($insertValues);
                        
                        if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                            echo '<div style="background:#d1ecf1; border:1px solid #bee5eb; padding:0.5em; margin:0.5em; border-radius:4px; color:#0c5460; font-size:12px;">';
                            echo '<strong>🆕 Inserted new general details for Submission ID ' . $submission_id . ':</strong> Fields: ' . implode(', ', array_slice($insertFields, 1));
                            echo '</div>';
                        }
                    }
                }
                $updatedCount++;
            }
            echo '<div style="padding:1em;color:green;font-weight:bold;background:#d4edda;border:1px solid #c3e6cb;border-radius:5px;margin:1em 0;">✅ Successfully updated ' . $updatedCount . ' out of ' . count($_POST['general_details']) . ' general details records!</div>';
        } catch (Exception $e) {
            echo '<div style="padding:1em;color:#721c24;font-weight:bold;background:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;margin:1em 0;">❌ Error updating general details: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    // Add POST handling to update section descriptions
    if ($isProcessingForm && isset($_POST['section_descriptions'])) {
        try {
            $pdo = db();
            ensure_schema();
            
            echo '<div style="background:#e8f5e8; border:1px solid #4caf50; padding:1em; margin:1em; border-radius:5px; color: #2e7d32;">';
            echo '<strong>🔍 Processing Section Descriptions Update:</strong><br>';
            echo 'Total section descriptions to process: ' . count($_POST['section_descriptions']) . '<br>';
            echo '</div>';
            
            $updatedCount = 0;
            foreach ($_POST['section_descriptions'] as $id => $data) {
                // Ensure we have valid ID and data
                if (!is_numeric($id) || !is_array($data)) {
                    continue; // Skip invalid entries
                }
                
                // Get description with default value if not set
                $description = isset($data['description']) ? (string)$data['description'] : '';
                
                try {
                    $updateStmt = $pdo->prepare("UPDATE section_descriptions SET description = ? WHERE id = ?");
                    $updateStmt->execute([$description, $id]);
                    $updatedCount++;
                } catch (Exception $e) {
                    // Log individual update errors but continue with others
                    error_log("Failed to update section description ID $id: " . $e->getMessage());
                }
            }
            echo '<div style="padding:1em;color:green;font-weight:bold;background:#d4edda;border:1px solid #c3e6cb;border-radius:5px;margin:1em 0;">✅ Successfully updated ' . $updatedCount . ' out of ' . count($_POST['section_descriptions']) . ' section descriptions!</div>';
        } catch (Exception $e) {
            echo '<div style="padding:1em;color:#721c24;font-weight:bold;background:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;margin:1em 0;">❌ Error updating section descriptions: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    // Check if any updates were made and show success message
    if ($isProcessingForm && (isset($_POST['answers']) || isset($_POST['general_details']) || isset($_POST['section_descriptions']))) {
        // Set success message in session for index.php to display
        $_SESSION['success_message'] = '🎉 All changes have been saved successfully!';
        
        // Debug: Log the redirect attempt
        error_log("Attempting redirect to index.php?saved=1");
        
        // Clear ALL output buffers to ensure clean redirect
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Ensure no output has been sent
        if (!headers_sent()) {
            // Redirect to index.php after successful save
            header('Location: index.php?saved=1');
            exit;
        } else {
            // Fallback if headers already sent
            error_log("Headers already sent, using JavaScript redirect");
            echo '<script>window.location.href = "index.php?saved=1";</script>';
            exit;
        }
    }
    
    echo '<div style="max-height:80vh;overflow:auto;">';
    // Wrap all content in form with unique action and hidden identifier
    echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" id="all_assessments_form">';
    echo '<input type="hidden" name="form_type" value="all_assessments_edit">';
    echo '<input type="hidden" name="stay_on_page" value="1">';
    echo '<input type="hidden" name="timestamp" value="' . time() . '">';
    foreach ($submissions as $sub) {
        echo '<div style="border:1px solid #ccc;border-radius:8px;margin-bottom:2rem;padding:1.5rem;background:#f9f9f9;">';
        echo '<h4 style="margin-top:0;">Assessment ID: ' . htmlspecialchars($sub['id']) . ' | ' . htmlspecialchars($sub['organization_name']) . ' | ' . htmlspecialchars($sub['assessment_date']) . '</h4>';
        echo '<b>Location:</b> ' . htmlspecialchars($sub['location']) . '<br>';
        if (!empty($sub['submitted_at'])) {
            echo '<b>Submitted At:</b> ' . htmlspecialchars($sub['submitted_at']) . '<br>';
        } else {
            echo '<b>Status:</b> <span style="color: #ffc107; font-weight: bold;">In Progress</span><br>';
        }
        
        // Member Information
        if (!empty($sub['name'])) {
            echo '<b>Member:</b> ' . htmlspecialchars($sub['name']);
            if (!empty($sub['designation'])) {
                echo ' <small>(' . htmlspecialchars($sub['designation']) . ')</small>';
            }
            echo '<br>';
        }

        // Simple status indicator
        $hasGeneralDetails = false;
        $hasSectionDescriptions = false;
        
        // Check if general details exist and have content
        $gdCheck = $pdo->prepare("SELECT COUNT(*) as count FROM general_details WHERE submission_id = ? AND (company_name IS NOT NULL AND TRIM(company_name) != '' OR annual_turnover IS NOT NULL AND TRIM(annual_turnover) != '' OR vision IS NOT NULL AND TRIM(vision) != '')");
        $gdCheck->execute([$sub['id']]);
        $hasGeneralDetails = $gdCheck->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        // Check if section descriptions exist and have content
        $sdCheck = $pdo->prepare("SELECT COUNT(*) as count FROM section_descriptions WHERE submission_id = ? AND description IS NOT NULL AND TRIM(description) != ''");
        $sdCheck->execute([$sub['id']]);
        $hasSectionDescriptions = $sdCheck->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        echo '<div style="margin:1em 0; padding:0.5em; background:#f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px; color: #6c757d;">';
        echo '<strong>📋 Data Status:</strong> ';
        echo ($hasGeneralDetails ? '✅' : '❌') . ' General Details | ';
        echo ($hasSectionDescriptions ? '✅' : '❌') . ' Section Descriptions';
        echo '</div>';
        
        // Summary of available data - REMOVED due to incorrect counting
        // Instead, let's show actual data when it exists
        
        // General Details - Show only if they actually exist and have content
        $gdStmt = $pdo->prepare("SELECT * FROM general_details WHERE submission_id = ?");
        $gdStmt->execute([$sub['id']]);
        $gd = $gdStmt->fetch(PDO::FETCH_ASSOC);
        
        // Only show general details if there's actual content
        if ($gd) {
            $hasContent = false;
            $fields = ['company_name', 'annual_turnover', 'number_of_units', 'company_type', 'plant_capacity', 'total_manpower', 'operating_hours', 'number_of_dept', 'ot_policy', 'incentive_policy', 'vision', 'mission', 'major_customers', 'major_products', 'required_improvements', 'current_projects', 'expansion_plan', 'erp_usage'];
            foreach ($fields as $field) {
                if (!empty(trim($gd[$field]))) {
                    $hasContent = true;
                    break;
                }
            }
            
            if ($hasContent) {
                echo '<details style="margin:1em 0;">';
                echo '<summary style="font-weight:bold;cursor:pointer; padding:0.8em; background:linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%); border: 2px solid #4caf50; border-radius: 8px; color: #2e7d32;">🏢 General Details (Editable)</summary>';
                echo '<div style="margin:0.5em 0 0 1.5em; padding:1em; background:#f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">';
                foreach ($fields as $field) {
                    $label = ucwords(str_replace('_', ' ', $field));
                    $value = isset($gd[$field]) ? $gd[$field] : '';
                    echo '<div style="margin-bottom:1em;">';
                    echo '<label style="display:block; margin-bottom:0.3em; font-weight:bold; color: #2e7d32; font-size: 13px;">' . $label . ':</label>';
                    echo '<textarea name="general_details[' . $sub['id'] . '][' . $field . ']" rows="3" style="width:100%; padding:0.5em; border:1px solid #ddd; border-radius:4px; font-size:12px; resize:vertical;">' . htmlspecialchars($value) . '</textarea>';
                    echo '</div>';
                }
                echo '</div></details>';
            }
        } else {
            // Show empty general details form if none exist
            echo '<details style="margin:1em 0;">';
            echo '<summary style="font-weight:bold;cursor:pointer; padding:0.8em; background:linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%); border: 2px solid #4caf50; border-radius: 8px; color: #2e7d32;">🏢 General Details (Add New)</summary>';
            echo '<div style="margin:0.5em 0 0 1.5em; padding:1em; background:#f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">';
            $fields = ['company_name', 'annual_turnover', 'number_of_units', 'company_type', 'plant_capacity', 'total_manpower', 'operating_hours', 'number_of_dept', 'ot_policy', 'incentive_policy', 'vision', 'mission', 'major_customers', 'major_products', 'required_improvements', 'current_projects', 'expansion_plan', 'erp_usage'];
            foreach ($fields as $field) {
                $label = ucwords(str_replace('_', ' ', $field));
                echo '<div style="margin-bottom:1em;">';
                echo '<label style="display:block; margin-bottom:0.3em; font-weight:bold; color: #2e7d32; font-size: 13px;">' . $label . ':</label>';
                echo '<textarea name="general_details[' . $sub['id'] . '][' . $field . ']" rows="3" style="width:100%; padding:0.5em; border:1px solid #ddd; border-radius:4px; font-size:12px; resize:vertical;"></textarea>';
                echo '</div>';
            }
            echo '</div></details>';
        }
        
        // Show all section descriptions in one place - only if they actually exist and have content
        $sectionDescCount = $pdo->prepare("SELECT COUNT(*) as count FROM section_descriptions WHERE submission_id = ? AND description IS NOT NULL AND TRIM(description) != ''");
        $sectionDescCount->execute([$sub['id']]);
        $descCount = $sectionDescCount->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($descCount > 0) {
            echo '<details style="margin:1em 0;">';
            echo '<summary style="font-weight:bold; cursor:pointer; padding:0.8em; background:linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%); border: 2px solid #2196f3; border-radius: 8px; color: #1976d2;">📝 All Section Descriptions (' . $descCount . ' total) - Editable</summary>';
            echo '<div style="margin:0.5em 0 0 1.5em; padding:1em; background:#f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">';
            
            $allDescs = $pdo->prepare("SELECT id, section_name, fill_number, description FROM section_descriptions WHERE submission_id = ? AND description IS NOT NULL AND TRIM(description) != '' ORDER BY section_name, fill_number");
            $allDescs->execute([$sub['id']]);
            $allDescriptions = $allDescs->fetchAll(PDO::FETCH_ASSOC);
            
            $currentSection = '';
            foreach ($allDescriptions as $desc) {
                if ($desc['section_name'] !== $currentSection) {
                    if ($currentSection !== '') echo '<hr style="margin:1em 0; border-color: #dee2e6;">';
                    $currentSection = $desc['section_name'];
                    echo '<h6 style="margin:0.5em 0; color: #2c3e50; font-size: 14px; font-weight: bold;">Section: ' . htmlspecialchars($currentSection) . '</h6>';
                }
                
                $fillLabel = ($desc['fill_number'] == 1) ? 'Initial Fill' : 'Fill ' . intval($desc['fill_number']);
                echo '<div style="margin-bottom:1em; padding:0.8em; background:white; border-radius: 6px; border: 1px solid #e9ecef;">';
                echo '<label style="display:block; margin-bottom:0.3em; font-weight:bold; color: #1565c0; font-size: 12px;">' . $fillLabel . ':</label>';
                echo '<textarea name="section_descriptions[' . $desc['id'] . '][description]" rows="4" style="width:100%; padding:0.5em; border:1px solid #ddd; border-radius:4px; font-size:12px; resize:vertical;">' . htmlspecialchars($desc['description']) . '</textarea>';
                echo '</div>';
            }
            
            echo '</div>';
            echo '</details>';
        }
        
        // Remove the old general details section since we moved it above
        
        // Answers
        try {
            // First check if answers table exists and has the correct structure
            $tableCheck = $pdo->query("SHOW TABLES LIKE 'answers'");
            if ($tableCheck->rowCount() == 0) {
                echo '<div style="margin:1em 0; padding:1em; background:#f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
                echo '<strong>❌ Error:</strong> The answers table does not exist in the database.';
                echo '</div>';
                return;
            }
            
            // Check if id column exists
            $columnCheck = $pdo->query("SHOW COLUMNS FROM answers LIKE 'id'");
            if ($columnCheck->rowCount() == 0) {
                echo '<div style="margin:1em 0; padding:1em; background:#f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
                echo '<strong>❌ Error:</strong> The answers table does not have an id column.';
                echo '</div>';
                return;
            }
            
            $answers = $pdo->prepare("SELECT id, submission_id, section_name, question_number, rating, remarks, image_path FROM answers WHERE submission_id = ? ORDER BY section_name, question_number+0, question_number");
            $answers->execute([$sub['id']]);
            $ans = $answers->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo '<div style="margin:1em 0; padding:1em; background:#f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
            echo '<strong>❌ Database Error:</strong> ' . htmlspecialchars($e->getMessage());
            echo '</div>';
            return;
        }
        
        // Debug: Show what answers were fetched
        if (isset($_GET['debug']) && $_GET['debug'] == '1') {
            echo '<div style="background:#e3f2fd; border:1px solid #2196f3; padding:1em; margin:1em; border-radius:5px; color:#1976d2;">';
            echo '<h4>🔍 Debug: Answers Data for Submission ' . $sub['id'] . '</h4>';
            echo '<p><strong>Total answers fetched:</strong> ' . count($ans) . '</p>';
            
            if (count($ans) > 0) {
                echo '<p><strong>First answer data:</strong></p>';
                echo '<pre style="background:#f8f9fa; padding:1em; border-radius:4px; font-size:12px;">' . print_r($ans[0], true) . '</pre>';
                
                echo '<p><strong>All answer IDs:</strong> ' . implode(', ', array_column($ans, 'id')) . '</p>';
                
                // Check table structure
                try {
                    $structure = $pdo->query("DESCRIBE answers")->fetchAll(PDO::FETCH_ASSOC);
                    echo '<p><strong>Answers table structure:</strong></p>';
                    echo '<ul>';
                    foreach ($structure as $col) {
                        echo '<li><strong>' . $col['Field'] . '</strong> - ' . $col['Type'] . ' - ' . $col['Key'] . '</li>';
                    }
                    echo '</ul>';
                } catch (Exception $e) {
                    echo '<p><strong>Error checking table structure:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
                }
            } else {
                echo '<p><strong>No answers found for this submission!</strong></p>';
            }
            echo '</div>';
        }
        
        if ($ans) {
            $current_section = '';
            foreach ($ans as $a) {
                if ($a['section_name'] !== $current_section) {
                    if ($current_section !== '') echo '</table>';
                    $current_section = $a['section_name'];
                    echo '<h5 style="margin:1em 0 0.5em 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">Section: ' . htmlspecialchars($current_section) . '</h5>';
                    
                    echo '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;background:#fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
                    echo '<tr style="background:linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);"><th style="padding: 12px; border: none;">Q#</th><th style="padding: 12px; border: none;">Rating</th><th style="padding: 12px; border: none;">Remarks</th><th style="padding: 12px; border: none;">Image</th></tr>';
                }
                // Before rendering editable fields, capture answer id safely
                $aid = isset($a['id']) ? $a['id'] : '';
                
                // Debug: Show the actual answer ID being used
                if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                    echo '<!-- Debug: Answer ID from DB: ' . $aid . ' -->';
                    echo '<!-- Debug: Full answer data: ' . print_r($a, true) . ' -->';
                    echo '<!-- Debug: Available keys: ' . implode(', ', array_keys($a)) . ' -->';
                    
                    // Show what form fields will be generated
                    echo '<!-- Debug: Will generate form fields: -->';
                    echo '<!--   Rating: answers[' . $aid . '][rating] -->';
                    echo '<!--   Remarks: answers[' . $aid . '][remarks] -->';
                }
                
                // Ensure we have a valid answer ID - this is critical for form submission
                if (empty($aid) || !is_numeric($aid)) {
                    echo '<!-- Warning: Invalid answer ID "' . $aid . '" for question ' . htmlspecialchars($a['question_number']) . ' -->';
                    continue; // Skip this answer if no valid ID
                }
                
                echo '<tr>';
                echo '<td>' . htmlspecialchars($a['question_number']) . '</td>';
                // Editable rating - Use actual answer ID from database
                echo '<td><input type="number" name="answers[' . $aid . '][rating]" min="0" max="5" value="' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '') . '" style="width:4em;"></td>';
                // Editable remarks - Use actual answer ID from database
                echo '<td><textarea name="answers[' . $aid . '][remarks]" rows="2" style="width:100%;">' . htmlspecialchars($a['remarks']) . '</textarea></td>';
                // Image link remains
                if ($a['image_path']) {
                    echo '<td><a href="../' . htmlspecialchars($a['image_path']) . '" target="_blank">View</a></td>';
                } else {
                    echo '<td>-</td>';
                }
                echo '</tr>';
            }
            if ($current_section !== '') echo '</table>';
        } else {
            // Show message if no answers found
            echo '<div style="margin:1em 0; padding:1em; background:#fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; color: #856404;">';
            echo '<strong>ℹ️ No answers found for this assessment.</strong> This assessment may not have been completed yet.';
            echo '</div>';
        }
        echo '<div style="margin:1em 0;">'
            . '<a href="download_pdf.php?id=' . $sub['id'] . '" class="btn btn-primary" style="margin-right:0.5em;" target="_blank">📄 Download PDF</a> '
            . '<button class="btn btn-primary" onclick="showGraph(' . $sub['id'] . ')">📊 View Graph</button>'
            . '</div>';
        echo '</div>';
    }
    // Add Save Changes button after all submissions - Make it float at bottom
    echo '<div style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; background: white; padding: 15px 25px; border-radius: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); border: 2px solid #28a745;">';
    echo '<button type="submit" class="btn btn-success" style="font-size: 16px; font-weight: bold; padding: 12px 25px; border-radius: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; color: white; box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);">💾 Save All Changes (Answers, General Details & Section Descriptions)</button>';
    echo '</div>';
    
    // Add bottom padding to prevent content from being hidden behind floating button
    echo '<div style="height: 100px;"></div>';
    
    // Close form
    echo '</form>';
    echo '</div>';
    
    // Add JavaScript to prevent form submission issues
    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            var form = document.getElementById("all_assessments_form");
            if (form) {
                form.addEventListener("submit", function(e) {
                    // Ensure form type is set
                    var formTypeInput = form.querySelector("input[name=\'form_type\']");
                    if (!formTypeInput || formTypeInput.value !== "all_assessments_edit") {
                        e.preventDefault();
                        alert("Form validation error. Please try again.");
                        return false;
                    }
                    
                    // Debug: Show what data is being submitted
                    console.log("Form submission - checking data...");
                    var ratingInputs = form.querySelectorAll("input[name*=\'[rating]\']");
                    console.log("Found " + ratingInputs.length + " rating inputs");
                    
                    ratingInputs.forEach(function(input, index) {
                        console.log("Rating input " + index + ": name=\'" + input.name + "\', value=\'" + input.value + "\'");
                        
                        // Extract the answer ID from the field name
                        var nameMatch = input.name.match(/answers\[(\d+)\]\[rating\]/);
                        if (nameMatch) {
                            console.log("  Answer ID extracted: " + nameMatch[1]);
                        } else {
                            console.log("  ⚠️ Could not extract Answer ID from field name");
                        }
                    });
                    
                    // Also check remarks fields
                    var remarksInputs = form.querySelectorAll("textarea[name*=\'[remarks]\']");
                    console.log("Found " + remarksInputs.length + " remarks inputs");
                    
                    remarksInputs.forEach(function(input, index) {
                        var nameMatch = input.name.match(/answers\[(\d+)\]\[remarks\]/);
                        if (nameMatch) {
                            console.log("Remarks input " + index + ": Answer ID " + nameMatch[1] + ", value=\'" + input.value + "\'");
                        }
                    });
                    
                    // Show loading state
                    var submitBtn = form.querySelector("button[type=\'submit\']");
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = "💾 Saving... Please wait...";
                    }
                });
            }
        });
    </script>';
} catch (Exception $e) {
    echo '<div style="color:red">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

