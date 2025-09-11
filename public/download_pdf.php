<?php
require_once __DIR__ . '/../lib/bootstrap.php';

// Check if the user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}
// Function to get question text based on section and question number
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

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('Invalid ID');
$pdo = db();
$sub = $pdo->prepare("SELECT * FROM submissions WHERE id = ?");
$sub->execute([$id]);
$sub = $sub->fetch(PDO::FETCH_ASSOC);
if (!$sub) die('Submission not found');
$answers = $pdo->prepare("SELECT * FROM answers WHERE submission_id = ? ORDER BY section_name, 
    CASE 
        WHEN question_number REGEXP '^[0-9]+$' THEN CAST(question_number AS UNSIGNED)
        WHEN question_number REGEXP '^[0-9]+_[0-9]+$' THEN CAST(SUBSTRING_INDEX(question_number, '_', 1) AS UNSIGNED) * 1000 + CAST(SUBSTRING_INDEX(question_number, '_', -1) AS UNSIGNED)
        ELSE 999999
    END, question_number");
$answers->execute([$id]);
$ans = $answers->fetchAll(PDO::FETCH_ASSOC);
$html = '<h2>Business Excellence Assessment</h2>';
$html .= '<b>Organization Name:</b> ' . htmlspecialchars($sub['organization_name']) . '<br>';
$html .= '<b>Assessment Date:</b> ' . htmlspecialchars($sub['assessment_date']) . '<br>';
$html .= '<b>Location:</b> ' . htmlspecialchars($sub['location']) . '<br>';
if (!empty($sub['submitted_at'])) {
    $html .= '<b>Submitted At:</b> ' . htmlspecialchars($sub['submitted_at']) . '<br>';
} else {
    $html .= '<b>Status:</b> <span style="color: #ffc107; font-weight: bold;">In Progress</span><br>';
}

// Member Information
if (!empty($sub['name'])) {
    $html .= '<b>Member:</b> ' . htmlspecialchars($sub['name']);
    if (!empty($sub['designation'])) {
        $html .= ' <small>(' . htmlspecialchars($sub['designation']) . ')</small>';
    }
    $html .= '<br>';
}

// General Details
$gdStmt = $pdo->prepare("SELECT * FROM general_details WHERE submission_id = ?");
$gdStmt->execute([$id]);
$gd = $gdStmt->fetch(PDO::FETCH_ASSOC);
if ($gd) {
    $html .= '<div style="margin:1em 0; padding:1em; background:#e8f5e8; border: 1px solid #4CAF50; border-radius: 8px;">';
    $html .= '<h4 style="margin:0 0 0.5em 0; color: #2e7d32; border-bottom: 2px solid #4CAF50; padding-bottom: 5px;">📋 General Details</h4>';
    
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
                $html .= '<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 10px; align-items: start;">';
                $hasContent = true;
            }
            $html .= '<div style="font-weight: 600; color: #2e7d32;">' . htmlspecialchars($label) . ':</div>';
            $html .= '<div style="color: #333; word-wrap: break-word;">' . nl2br(htmlspecialchars($gd[$field])) . '</div>';
        }
    }
    
    if ($hasContent) {
        $html .= '</div>';
    } else {
        $html .= '<div style="color: #666; font-style: italic;">No general details available</div>';
    }
    $html .= '</div>';
}
// Answers
if ($ans) {
    $current_section = '';
    foreach ($ans as $a) {
        if ($a['section_name'] !== $current_section) {
            if ($current_section !== '') $html .= '</table>';
            $current_section = $a['section_name'];
            $html .= '<h4>Section: ' . htmlspecialchars($current_section) . '</h4>';
            
            // Fetch and display section descriptions
            $descStmt = $pdo->prepare("SELECT fill_number, description FROM section_descriptions WHERE submission_id = ? AND section_name = ? ORDER BY fill_number");
            $descStmt->execute([$id, $current_section]);
            $descs = $descStmt->fetchAll(PDO::FETCH_ASSOC);
            if ($descs) {
                $html .= '<div style="margin-bottom:1em; padding:0.5em; background:#fff3cd; border: 1px solid #ffc107; border-radius: 5px;"><strong style="color: #856404;">📝 Section Descriptions:</strong>';
                foreach ($descs as $dr) {
                    $html .= '<div style="margin:0.5em 0; padding: 0.5em; background: white; border-radius: 3px; border-left: 3px solid #ffc107;">';
                    $html .= '<strong style="color: #856404;">Fill #' . intval($dr['fill_number']) . ':</strong> ';
                    $html .= nl2br(htmlspecialchars($dr['description']));
                    $html .= '</div>';
                }
                $html .= '</div>';
            }
            
            $html .= '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;">';
            $html .= '<tr><th>Q#</th><th>Question Text</th><th>Rating</th><th>Remarks</th></tr>';
        }
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($a['question_number']) . '</td>';
        $html .= '<td style="max-width: 300px; word-wrap: break-word;">' . htmlspecialchars(getQuestionText($a['section_name'], $a['question_number'])) . '</td>';
        $html .= '<td>' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '-') . '</td>';
        $html .= '<td>' . nl2br(htmlspecialchars($a['remarks'])) . '</td>';
        $html .= '</tr>';
    }
    if ($current_section !== '') $html .= '</table>';
}
// Try mPDF
$mpdf_path = __DIR__ . '/../vendor/autoload.php';
if (file_exists($mpdf_path)) {
    require_once $mpdf_path;
    $mpdf = new \Mpdf\Mpdf();
    $mpdf->WriteHTML($html);
    $mpdf->Output('assessment_'.$id.'.pdf', 'D'); // Force download
    exit;
}
// Fallback: output HTML and auto-trigger print dialog
header('Content-Type: text/html');
echo '<div style="padding:2em;">';
echo '<h3 style="color:#0d6efd;">PDF library not installed. This page will open your browser\'s print dialog so you can save as PDF.</h3>';
echo $html;
echo '<script>window.onload = function(){ window.print(); };</script>';
echo '</div>';
