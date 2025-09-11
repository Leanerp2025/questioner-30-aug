<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../lib/bootstrap.php';

// Check if the user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

ensure_schema();
$pdo = db();

// Function to get question text based on section and question number
if (!function_exists('getQuestionText')) {
function getQuestionText($section_name, $question_number) {
    $questions = [];
    
    // Convert section name to lowercase for case-insensitive matching
    $section_name = strtolower($section_name);
    
    switch ($section_name) {
        case 'dwm':
            $questions = [
                1 => 'Are leaders actively involved in daily stand-up meetings and reinforcing Lean principles?',
                2 => 'Do leaders provide regular coaching and mentoring to ensure Lean practices are understood and followed?',
                3 => 'Are standardized work documents current, accessible, and effectively utilized by operators?',
                4 => 'Are deviations from standardized work promptly identified and addressed?',
                5 => 'Are abnormalities visible through visual management and acted upon effectively?',
                6 => 'Are structured problem-solving tools (e.g., 5 Whys, Fishbone Diagrams) consistently used to address issues?',
                7 => 'Do employees feel empowered to propose and implement process improvements?',
                8 => 'Are KPIs reviewed daily, and are corrective actions taken when performance falls short of targets?',
                9 => 'Is there a structured review mechanism (e.g., tiered meetings) to escalate and address issues across levels of the organization?',
                10 => 'Are KPIs well-defined, relevant to manufacturing objectives, and covering all critical areas (e.g., quality, productivity, safety, and waste)?'
            ];
            break;
        case 'hrms':
            $questions = [
                1 => 'Are HR policies and procedures clearly documented and accessible to all employees?',
                2 => 'Is there a structured onboarding process for new employees?',
                3 => 'Are performance evaluation systems consistently applied across all departments?',
                4 => 'Is there a formal training and development program for employees?',
                5 => 'Are employee grievances handled promptly and fairly?',
                6 => 'Is there a system for identifying and developing high-potential employees?',
                7 => 'Are safety protocols clearly communicated and regularly reviewed?',
                8 => 'Is there a mechanism for employee feedback and suggestions?',
                9 => 'Are compensation and benefits policies competitive and fair?',
                10 => 'Is there a formal succession planning process in place?'
            ];
            break;
        case 'ppc':
            $questions = [
                1 => 'Are production schedules clearly defined and communicated to all relevant departments?',
                2 => 'Is there a system for tracking and managing production progress?',
                3 => 'Are material requirements properly planned and communicated?',
                4 => 'Is there a mechanism for handling production delays and disruptions?',
                5 => 'Are production targets realistic and achievable?',
                6 => 'Is there a system for monitoring and controlling production costs?',
                7 => 'Are production processes standardized and documented?',
                8 => 'Is there a mechanism for continuous improvement in production planning?',
                9 => 'Are production resources (equipment, manpower) properly allocated?',
                10 => 'Is there a system for measuring and improving production efficiency?'
            ];
            break;
        case 'prod':
            $questions = [
                1 => 'Are production processes clearly defined and documented?',
                2 => 'Is there a system for monitoring production quality and performance?',
                3 => 'Are production targets realistic and consistently achieved?',
                4 => 'Is there a mechanism for handling production issues and bottlenecks?',
                5 => 'Are production resources (equipment, manpower) properly utilized?',
                6 => 'Is there a system for continuous improvement in production processes?',
                7 => 'Are production costs monitored and controlled effectively?',
                8 => 'Is there a mechanism for employee training and skill development?',
                9 => 'Are production schedules adhered to consistently?',
                10 => 'Is there a system for measuring and improving production efficiency?'
            ];
            break;
        case 'quality':
            $questions = [
                1 => 'Are quality standards clearly defined and communicated to all employees?',
                2 => 'Is there a system for monitoring and controlling product quality?',
                3 => 'Are quality control procedures consistently followed?',
                4 => 'Is there a mechanism for handling quality issues and customer complaints?',
                5 => 'Are quality metrics regularly reviewed and acted upon?',
                6 => 'Is there a system for continuous improvement in quality processes?',
                7 => 'Are quality training programs regularly conducted?',
                8 => 'Is there a mechanism for supplier quality management?',
                9 => 'Are quality costs monitored and controlled effectively?',
                10 => 'Is there a system for measuring and improving customer satisfaction?'
            ];
            break;
        case 'stores':
            $questions = [
                1 => 'Are inventory levels properly monitored and controlled?',
                2 => 'Is there a system for managing stock levels and reorder points?',
                3 => 'Are storage areas organized and properly maintained?',
                4 => 'Is there a mechanism for handling inventory discrepancies?',
                5 => 'Are inventory costs monitored and controlled effectively?',
                6 => 'Is there a system for continuous improvement in inventory management?',
                7 => 'Are inventory procedures clearly documented and followed?',
                8 => 'Is there a mechanism for supplier performance evaluation?',
                9 => 'Are inventory reports regularly generated and reviewed?',
                10 => 'Is there a system for measuring and improving inventory accuracy?'
            ];
            break;
        case 'layout':
            $questions = [
                1 => 'Is the facility layout optimized for efficient material flow?',
                2 => 'Are workstations properly designed and ergonomically sound?',
                3 => 'Is there adequate space for all operations and storage needs?',
                4 => 'Are safety considerations integrated into the layout design?',
                5 => 'Is the layout flexible enough to accommodate future changes?',
                6 => 'Are material handling routes optimized for efficiency?',
                7 => 'Is there adequate lighting and ventilation in all areas?',
                8 => 'Are emergency exits and evacuation routes clearly marked?',
                9 => 'Is the layout designed to minimize waste and improve productivity?',
                10 => 'Is there a system for continuous improvement in layout design?'
            ];
            break;
    }
    
    // Handle alphanumeric question numbers like "1_1"
    if (strpos($question_number, '_') !== false) {
        $parts = explode('_', $question_number);
        $main_question = intval($parts[0]);
        $sub_question = intval($parts[1]);
        
        if (isset($questions[$main_question])) {
            return $questions[$main_question];
        }
    }
    
    // Handle regular numeric question numbers
    if (isset($questions[intval($question_number)])) {
        return $questions[intval($question_number)];
    }
    
    // Fallback for unknown questions
    return "Question text not available";
}
}

 

// Handle form submission for editing
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_type']) && $_POST['form_type'] === 'all_assessments_edit') {
    try {
        $pdo->beginTransaction();
        $errors = [];
        $warnings = [];
        $updatedCount = 0;

        // Optionally update submission metadata only if submission_id is provided
        $submissionId = isset($_POST['submission_id']) && is_numeric($_POST['submission_id']) ? (int)$_POST['submission_id'] : 0;
        if ($submissionId > 0) {
            // Combine member names and designations into comma-separated strings
            $member_names = $_POST['member_names'] ?? [];
            $member_designations = $_POST['member_designations'] ?? [];
            $all_names = implode(', ', array_filter(array_map('trim', $member_names)));
            $all_designations = implode(', ', array_map('trim', $member_designations));

            // Fetch existing values to avoid undefined keys
            $currStmt = $pdo->prepare("SELECT organization_name, location, assessment_date FROM submissions WHERE id = ?");
            $currStmt->execute([$submissionId]);
            $current = $currStmt->fetch(PDO::FETCH_ASSOC) ?: ['organization_name' => '', 'location' => '', 'assessment_date' => date('Y-m-d')];

            $organization_name = isset($_POST['organization_name']) ? $_POST['organization_name'] : $current['organization_name'];
            $location = isset($_POST['location']) ? $_POST['location'] : $current['location'];
            $assessment_date = isset($_POST['assessment_date']) ? $_POST['assessment_date'] : $current['assessment_date'];

            $stmt = $pdo->prepare("UPDATE submissions SET organization_name = ?, location = ?, assessment_date = ?, name = ?, designation = ? WHERE id = ?");
            $stmt->execute([
                $organization_name,
                $location,
                $assessment_date,
                $all_names,
                $all_designations,
                $submissionId
            ]);
            $updatedCount += $stmt->rowCount();
        }
        
        if (isset($_POST['answers']) && is_array($_POST['answers'])) {
            foreach ($_POST['answers'] as $answerId => $answerData) {
                $answerId = intval($answerId);
                
                // Validate answer ID
                if ($answerId <= 0) {
                    $errors[] = "Invalid answer ID: $answerId";
                    continue;
                }
                
                $rating = null;
                $remarks = '';
                
                // Handle rating
                if (isset($answerData['rating'])) {
                    if ($answerData['rating'] === '' || $answerData['rating'] === null) {
                        $rating = null;
                    } else {
                        $rating = intval($answerData['rating']);
                        if ($rating < 0 || $rating > 5) {
                            $errors[] = "Invalid rating for answer ID $answerId: Rating must be between 0 and 5";
                            continue;
                        }
                    }
                }
                
                // Handle remarks
                if (isset($answerData['remarks'])) {
                    $remarks = trim($answerData['remarks']);
                    // Limit remarks length to prevent database issues
                    if (strlen($remarks) > 65535) {
                        $warnings[] = "Remarks for answer ID $answerId truncated (too long)";
                        $remarks = substr($remarks, 0, 65535);
                    }
                }
                
                // Check if answer exists before updating
                $checkStmt = $pdo->prepare("SELECT id FROM answers WHERE id = ?");
                $checkStmt->execute([$answerId]);
                if ($checkStmt->rowCount() === 0) {
                    $errors[] = "Answer ID $answerId not found in database";
                    continue;
                }
                
                // Update the answer in the database
                $stmt = $pdo->prepare("UPDATE answers SET rating = ?, remarks = ? WHERE id = ?");
                if ($stmt->execute([$rating, $remarks, $answerId])) {
                    $updatedCount++;
                } else {
                    $errors[] = "Failed to update answer ID $answerId";
                }
            }
        } else {
            $warnings[] = "No answer data received";
        }
        
        // Commit DB changes
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }

        // Show success/error/warning messages
        $messageType = '';
        $messageText = '';
        $messageStyle = '';
        
        if (!empty($errors)) {
            $messageType = 'error';
            $messageText = '❌ Errors occurred: ' . implode(', ', $errors);
            $messageStyle = 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;';
        } elseif ($updatedCount > 0) {
            $messageType = 'success';
            $messageText = 'Successfully updated answer(s) in the database.';
            $messageStyle = 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
            
            if (!empty($warnings)) {
                $messageText .= ' Warnings: ' . implode(', ', $warnings);
            }
        } elseif (!empty($warnings)) {
            $messageType = 'warning';
            $messageText = '⚠️ ' . implode(', ', $warnings);
            $messageStyle = 'background: #fff3cd; color: #856404; border: 1px solid #ffeaa7;';
        } else {
            $messageType = 'info';
            $messageText = 'ℹ️ No changes were made.';
            $messageStyle = 'background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb;';
        }
        
        if ($messageText) {
            // Show success message briefly before redirecting
            if ($messageType === 'success') {
                // For success, show a brief message then redirect
                echo '<div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1001; padding: 20px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); ' . $messageStyle . ' text-align: center; min-width: 300px;">';
                echo '<div style="font-size: 1.2em; margin-bottom: 10px;">' . $messageText . '</div>';
                echo '<div style="font-size: 0.9em; color: #666;">Redirecting to main page...</div>';
                echo '</div>';
                
                // Hide loading overlay
                echo '<script>document.getElementById("loading-overlay").style.display = "none";</script>';
                
                // Redirect after 2 seconds
                echo '<script>setTimeout(function() { window.location.href = "index.php?message=' . urlencode($messageText) . '&message_type=' . urlencode($messageType) . '"; }, 2000);</script>';
            } else {
                // For errors/warnings, show message on current page
                echo '<div style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1001; padding: 15px 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); ' . $messageStyle . '">';
                echo $messageText;
                echo '</div>';
            }
        }
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo '<div style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1001; background: #f8d7da; color: #721c24; padding: 15px 25px; border-radius: 8px; border: 1px solid #f5c6cb; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">';
        echo '❌ Database error: ' . htmlspecialchars($e->getMessage());
        echo '</div>';
    }
}

try {
    $pdo = db();
    
    // Handle search functionality
    $search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
    $search_type = isset($_GET['search_type']) ? $_GET['search_type'] : 'all';
    
    // Build the query based on search parameters
    $where_conditions = [];
    $params = [];
    
    if (!empty($search_term)) {
        switch ($search_type) {
            case 'organization':
                $where_conditions[] = "organization_name LIKE ?";
                $params[] = "%$search_term%";
                break;
            case 'location':
                $where_conditions[] = "location LIKE ?";
                $params[] = "%$search_term%";
                break;
            case 'members':
                $where_conditions[] = "(name LIKE ? OR designation LIKE ?)";
                $params[] = "%$search_term%";
                $params[] = "%$search_term%";
                break;
            case 'date':
                $where_conditions[] = "assessment_date LIKE ?";
                $params[] = "%$search_term%";
                break;
            case 'all':
            default:
                $where_conditions[] = "(organization_name LIKE ? OR location LIKE ? OR name LIKE ? OR designation LIKE ? OR assessment_date LIKE ?)";
                $params[] = "%$search_term%";
                $params[] = "%$search_term%";
                $params[] = "%$search_term%";
                $params[] = "%$search_term%";
                $params[] = "%$search_term%";
                break;
        }
    }
    
    $sql = "SELECT * FROM submissions";
    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(" AND ", $where_conditions);
    }
    $sql .= " ORDER BY id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Display search form
    echo '<div style="background: #f8f9fa; padding: 20px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #dee2e6;">';
    echo '<h3 style="margin-top: 0; color: #495057;">🔍 Search Assessments</h3>';
    echo '<form method="get" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">';
    echo '<div style="flex: 1; min-width: 200px;">';
    echo '<label for="search" style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057;">Search Term:</label>';
    echo '<input type="text" id="search" name="search" value="' . htmlspecialchars($search_term) . '" placeholder="Enter search term..." style="width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">';
    echo '</div>';
    echo '<div style="min-width: 150px;">';
    echo '<label for="search_type" style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057;">Search In:</label>';
    echo '<select id="search_type" name="search_type" style="width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">';
    echo '<option value="all"' . ($search_type === 'all' ? ' selected' : '') . '>All Fields</option>';
    echo '<option value="organization"' . ($search_type === 'organization' ? ' selected' : '') . '>Organization Name</option>';
    echo '<option value="location"' . ($search_type === 'location' ? ' selected' : '') . '>Location</option>';
    echo '<option value="members"' . ($search_type === 'members' ? ' selected' : '') . '>Members</option>';
    echo '<option value="date"' . ($search_type === 'date' ? ' selected' : '') . '>Assessment Date</option>';
    echo '</select>';
    echo '</div>';
    echo '<div style="display: flex; gap: 10px;">';
    echo '<button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">🔍 Search</button>';
    echo '<a href="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" style="padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; font-size: 14px;">🔄 Clear</a>';
    echo '</div>';
    echo '</form>';
    
    // Display search results count
    if (!empty($search_term)) {
        echo '<div style="margin-top: 15px; padding: 10px; background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px; color: #0056b3;">';
        echo '📊 Found ' . count($submissions) . ' assessment(s) matching "' . htmlspecialchars($search_term) . '"';
        echo '</div>';
    }
    echo '</div>';
    
    if (!$submissions) {
        echo '<div style="padding:1em; text-align: center; color: #6c757d; font-style: italic;">';
        if (!empty($search_term)) {
            echo 'No assessments found matching your search criteria.';
        } else {
            echo 'No assessments found.';
        }
        echo '</div>';
        exit;
    }
    
    echo '<div style="max-height:80vh;overflow:auto;">';
    echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" id="all_assessments_form">';
    echo '<input type="hidden" name="form_type" value="all_assessments_edit">';
    

    
    foreach ($submissions as $sub) {
        echo '<div style="border:1px solid #ccc;border-radius:8px;margin-bottom:2rem;padding:1.5rem;background:#f9f9f9;">';
        echo '<h4 style="margin-top:0;">Assessment ID: ' . htmlspecialchars($sub['id']) . ' | ' . htmlspecialchars($sub['organization_name']) . ' | ' . htmlspecialchars($sub['assessment_date']) . '</h4>';
        
        // Display member information
        if (!empty($sub['name'])) {
            echo '<div style="margin:1em 0; padding:1em; background:#e3f2fd; border: 1px solid #2196F3; border-radius: 8px;">';
            echo '<h5 style="margin:0 0 0.5em 0; color: #1565C0; border-bottom: 2px solid #2196F3; padding-bottom: 5px;">👥 Member Information</h5>';
            echo '<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 10px; align-items: start;">';
            echo '<div style="font-weight: 600; color: #1565C0;">Names:</div>';
            echo '<div style="color: #333; word-wrap: break-word;">' . htmlspecialchars($sub['name']) . '</div>';
            if (!empty($sub['designation'])) {
                echo '<div style="font-weight: 600; color: #1565C0;">Designations:</div>';
                echo '<div style="color: #333; word-wrap: break-word;">' . htmlspecialchars($sub['designation']) . '</div>';
            }
            echo '</div>';
            echo '</div>';
        }
        
        // Get general details for this submission
        try {
            $generalDetails = $pdo->prepare("SELECT * FROM general_details WHERE submission_id = ?");
            $generalDetails->execute([$sub['id']]);
            $gd = $generalDetails->fetch(PDO::FETCH_ASSOC);
            
            if ($gd) {
                echo '<div style="margin:1em 0; padding:1em; background:#e8f5e8; border: 1px solid #4CAF50; border-radius: 8px;">';
                echo '<h5 style="margin:0 0 0.5em 0; color: #2e7d32; border-bottom: 2px solid #4CAF50; padding-bottom: 5px;">📋 General Details</h5>';
                
                $generalFields = [
                    'company_name' => 'Company Name',
                    'annual_turnover' => 'Annual Turnover',
                    'number_of_units' => 'Number of Units',
                    'company_type' => 'Company Type',
                    'plant_capacity' => 'Plant Capacity',
                    'total_manpower' => 'Total Manpower',
                    'operating_hours' => 'Operating Hours',
                    'number_of_dept' => 'Number of Departments',
                    'ot_policy' => 'OT Policy',
                    'incentive_policy' => 'Incentive Policy',
                    'vision' => 'Vision',
                    'mission' => 'Mission',
                    'major_customers' => 'Major Customers',
                    'major_products' => 'Major Products',
                    'required_improvements' => 'Required Improvements',
                    'current_projects' => 'Current Projects',
                    'expansion_plan' => 'Expansion Plan',
                    'erp_usage' => 'ERP Usage'
                ];
                
                $hasContent = false;
                foreach ($generalFields as $field => $label) {
                    if (isset($gd[$field]) && trim($gd[$field]) !== '') {
                        if (!$hasContent) {
                            echo '<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 10px; align-items: start;">';
                            $hasContent = true;
                        }
                        echo '<div style="font-weight: 600; color: #2e7d32;">' . htmlspecialchars($label) . ':</div>';
                        echo '<div style="color: #333; word-wrap: break-word;">' . nl2br(htmlspecialchars($gd[$field])) . '</div>';
                    }
                }
                
                if ($hasContent) {
                    echo '</div>';
                } else {
                    echo '<div style="color: #666; font-style: italic;">No general details available</div>';
                }
                echo '</div>';
            }
        } catch (Exception $e) {
            // Silently continue if general_details table doesn't exist
        }
        
        // Get section descriptions for this submission
        try {
            $sectionDescriptions = $pdo->prepare("SELECT * FROM section_descriptions WHERE submission_id = ? ORDER BY section_name, fill_number");
            $sectionDescriptions->execute([$sub['id']]);
            $sections = $sectionDescriptions->fetchAll(PDO::FETCH_ASSOC);
            
            if ($sections) {
                echo '<div style="margin:1em 0; padding:1em; background:#fff3cd; border: 1px solid #ffc107; border-radius: 8px;">';
                echo '<h5 style="margin:0 0 0.5em 0; color: #856404; border-bottom: 2px solid #ffc107; padding-bottom: 5px;">📝 Section Descriptions</h5>';
                
                foreach ($sections as $section) {
                    echo '<div style="margin-bottom: 1em; padding: 0.5em; background: white; border-radius: 5px; border-left: 4px solid #ffc107;">';
                    echo '<div style="font-weight: 600; color: #856404;">' . htmlspecialchars($section['section_name']) . ' (Fill #' . htmlspecialchars($section['fill_number']) . ')</div>';
                    echo '<div style="color: #333; margin-top: 0.5em; word-wrap: break-word;">' . nl2br(htmlspecialchars($section['description'])) . '</div>';
                    echo '</div>';
                }
                echo '</div>';
            }
        } catch (Exception $e) {
            // Silently continue if section_descriptions table doesn't exist
        }
        
        // Get answers for this submission
        try {
            $answers = $pdo->prepare("SELECT id, submission_id, section_name, question_number, rating, remarks, image_path FROM answers WHERE submission_id = ? ORDER BY section_name, 
                CASE 
                    WHEN question_number REGEXP '^[0-9]+$' THEN CAST(question_number AS UNSIGNED)
                    WHEN question_number REGEXP '^[0-9]+_[0-9]+$' THEN CAST(SUBSTRING_INDEX(question_number, '_', 1) AS UNSIGNED) * 1000 + CAST(SUBSTRING_INDEX(question_number, '_', -1) AS UNSIGNED)
                    ELSE 999999
                END, question_number");
            $answers->execute([$sub['id']]);
            $ans = $answers->fetchAll(PDO::FETCH_ASSOC);
            
            if ($ans) {
                $current_section = '';
                foreach ($ans as $a) {
                    if ($a['section_name'] !== $current_section) {
                        if ($current_section !== '') echo '</table>';
                        $current_section = $a['section_name'];
                        echo '<h5 style="margin:1em 0 0.5em 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">Section: ' . htmlspecialchars($current_section) . '</h5>';
                        
                        echo '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;background:#fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); table-layout: fixed;">';
                        echo '<tr style="background:linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">';
                        echo '<th style="padding: 12px; border: none; width: 8%;">Q#</th>';
                        echo '<th style="padding: 12px; border: none; width: 35%;">Question Text</th>';
                        echo '<th style="padding: 12px; border: none; width: 12%;">Rating</th>';
                        echo '<th style="padding: 12px; border: none; width: 35%;">Remarks</th>';
                        echo '<th style="padding: 12px; border: none; width: 10%;">Image</th>';
                        echo '</tr>';
                    }
                    
                    $aid = isset($a['id']) ? $a['id'] : '';
                    
                    if (empty($aid) || !is_numeric($aid)) {
                        continue;
                    }
                    
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($a['question_number']) . '</td>';
                    echo '<td style="max-width: 300px; word-wrap: break-word; font-size: 0.9em; line-height: 1.4; color: #555;">' . htmlspecialchars(getQuestionText($a['section_name'], $a['question_number'])) . '</td>';
                    echo '<td><input type="number" name="answers[' . $aid . '][rating]" min="0" max="5" value="' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '') . '" style="width:4em;">';
                    echo '<input type="hidden" name="answers[' . $aid . '][original_rating]" value="' . htmlspecialchars($a['rating']) . '">';
                    echo '</td>';
                    echo '<td><textarea name="answers[' . $aid . '][remarks]" rows="2" style="width:100%;">' . htmlspecialchars($a['remarks']) . '</textarea>';
                    echo '<input type="hidden" name="answers[' . $aid . '][original_remarks]" value="' . htmlspecialchars($a['remarks']) . '">';
                    echo '</td>';
                    
                    if ($a['image_path']) {
                        echo '<td><a href="../' . htmlspecialchars($a['image_path']) . '" target="_blank">View</a></td>';
                    } else {
                        echo '<td>-</td>';
                    }
                    echo '</tr>';
                }
                if ($current_section !== '') echo '</table>';
            } else {
                echo '<div style="margin:1em 0; padding:1em; background:#fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; color: #856404;">';
                echo '<strong>ℹ️ No answers found for this assessment.</strong> This assessment may not have been completed yet.';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div style="margin:1em 0; padding:1em; background:#f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
            echo '<strong>❌ Database Error:</strong> ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        
        // Action buttons
        echo '<div style="margin:1em 0;">'
            . '<a href="download_pdf.php?id=' . $sub['id'] . '" class="btn btn-success" style="margin-right:0.5em;" target="_blank">📄 Download PDF</a> '
            . '<button type="button" class="btn btn-info" onclick="event.preventDefault(); showGraph(' . $sub['id'] . ');">📊 View Graph</button>'
            . '</div>';
        echo '</div>';
    }
    
    // Save button
    echo '<div style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; background: white; padding: 15px 25px; border-radius: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); border: 2px solid #28a745;">';
    echo '<button type="submit" class="btn btn-success" style="font-size: 16px; font-weight: bold; padding: 12px 25px; border-radius: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; color: white; box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);">💾 Save All Changes</button>';
    echo '</div>';
    
    // Changes summary display
    echo '<div id="changes-summary" style="position: fixed; bottom: 100px; left: 50%; transform: translateX(-50%); z-index: 999; background: #e7f3ff; color: #0c5460; padding: 10px 20px; border-radius: 20px; border: 1px solid #bee5eb; display: none; font-size: 14px;">';
    echo '<span id="changes-count">0</span> change(s) detected';
    echo '</div>';
    
    echo '<div style="height: 100px;"></div>';
    echo '</form>';
    echo '</div>';
    
    // Add debugging script
    echo '<script>
    console.log("all_assessments.php loaded");
    console.log("showGraph function available:", typeof window.showGraph);
    console.log("Chart.js available:", typeof Chart);
    console.log("Graph modal element:", document.getElementById("graph-modal"));
    

    
    // Auto-hide success/error messages after 5 seconds
    setTimeout(function() {
        const messages = document.querySelectorAll("[style*=\'position: fixed\']");
        messages.forEach(function(msg) {
            if (msg.style.position === "fixed") {
                msg.style.display = "none";
            }
        });
        
        // Also hide loading overlay if it\'s still visible
        document.getElementById("loading-overlay").style.display = "none";
    }, 5000);
    
    // Hide loading overlay immediately when page loads
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById("loading-overlay").style.display = "none";
    });
    
    // Function to mark fields as changed
    function markAsChanged(input) {
        input.classList.add("changed");
        input.style.backgroundColor = "#fff3cd";
        input.style.borderColor = "#ffc107";
        updateChangesSummary();
    }
    
    // Function to mark fields as unchanged
    function markAsUnchanged(input) {
        input.classList.remove("changed");
        input.style.backgroundColor = "";
        input.style.borderColor = "";
        updateChangesSummary();
    }
    
    // Function to update changes summary
    function updateChangesSummary() {
        const changedInputs = document.querySelectorAll(".changed");
        const summary = document.getElementById("changes-summary");
        const countSpan = document.getElementById("changes-count");
        
        if (changedInputs.length > 0) {
            summary.style.display = "block";
            countSpan.textContent = changedInputs.length;
        } else {
            summary.style.display = "none";
        }
    }
    
    // Add change detection to all inputs
    document.addEventListener("DOMContentLoaded", function() {
        const inputs = document.querySelectorAll("input[type=\'number\'], textarea");
        inputs.forEach(function(input) {
            // Store original value
            input.dataset.originalValue = input.value;
            
            // Add change event listener
            input.addEventListener("input", function() {
                if (this.value !== this.dataset.originalValue) {
                    markAsChanged(this);
                } else {
                    markAsUnchanged(this);
                }
            });
            
            // Add blur event listener to handle empty values
            input.addEventListener("blur", function() {
                if (this.value === "" && this.dataset.originalValue === "") {
                    markAsUnchanged(this);
                }
            });
        });
    });
    
    // Add confirmation before saving
    document.getElementById("all_assessments_form").addEventListener("submit", function(e) {
        const changedInputs = document.querySelectorAll(".changed");
        
        if (changedInputs.length === 0) {
            e.preventDefault();
            alert("No changes detected. Nothing to save.");
            return false;
        }
        
        if (!confirm("Are you sure you want to save " + changedInputs.length + " change(s)? This will update the database.")) {
            e.preventDefault();
            return false;
        }
        
        // Show loading state
        const submitBtn = this.querySelector("button[type=\'submit\']");
        submitBtn.innerHTML = "💾 Saving...";
        submitBtn.disabled = true;
        
        // Show loading overlay
        document.getElementById("loading-overlay").style.display = "flex";
        
        // Prevent double submission
        this.dataset.submitting = "true";
        
        // Re-enable button after 3 seconds to prevent permanent disable
        setTimeout(() => {
            if (submitBtn.disabled) {
                submitBtn.innerHTML = "💾 Save All Changes";
                submitBtn.disabled = false;
                this.dataset.submitting = "false";
                document.getElementById("loading-overlay").style.display = "none";
            }
        }, 3000);
    });
    
    // Prevent form submission if already submitting
    document.getElementById("all_assessments_form").addEventListener("submit", function(e) {
        if (this.dataset.submitting === "true") {
            e.preventDefault();
            return false;
        }
    });
    

    </script>';
    
    // Add CSS for changed fields
    echo '<style>
    .changed {
        background-color: #fff3cd !important;
        border-color: #ffc107 !important;
        box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25) !important;
    }
    
    input[type="number"], textarea {
        transition: all 0.3s ease;
    }
    
    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 10000;
    }
    
    .loading-spinner {
        background: white;
        padding: 30px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    }
    
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #28a745;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin: 0 auto 15px;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>';
    
    // Add loading overlay
    echo '<div id="loading-overlay" class="loading-overlay">';
    echo '<div class="loading-spinner">';
    echo '<div class="spinner"></div>';
    echo '<div>Saving changes to database...</div>';
    echo '</div>';
    echo '</div>';
    
} catch (Exception $e) {
    echo '<div style="color:red">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

