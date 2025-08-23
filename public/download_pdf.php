<?php
require_once __DIR__ . '/../lib/bootstrap.php';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die('Invalid ID');
$pdo = db();
$sub = $pdo->prepare("SELECT * FROM submissions WHERE id = ?");
$sub->execute([$id]);
$sub = $sub->fetch(PDO::FETCH_ASSOC);
if (!$sub) die('Submission not found');
$answers = $pdo->prepare("SELECT * FROM answers WHERE submission_id = ? ORDER BY section_name, question_number+0, question_number");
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
    $html .= '<h4>General Details</h4>';
    $fields = ['company_name', 'annual_turnover', 'number_of_units', 'company_type', 'plant_capacity', 'total_manpower', 'operating_hours', 'number_of_dept', 'ot_policy', 'incentive_policy', 'vision', 'mission', 'major_customers', 'major_products', 'required_improvements', 'current_projects', 'expansion_plan', 'erp_usage'];
    foreach ($fields as $field) {
        if (!empty($gd[$field])) {
            $label = ucwords(str_replace('_', ' ', $field));
            $html .= '<b>' . $label . ':</b> ' . nl2br(htmlspecialchars($gd[$field])) . '<br>';
        }
    }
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
                $html .= '<div style="margin-bottom:1em; padding:0.5em; background:#eef;"><strong>Section Descriptions:</strong>';
                foreach ($descs as $dr) {
                    $html .= '<p style="margin:0.5em 0;">Fill ' . intval($dr['fill_number']) . ': ' . nl2br(htmlspecialchars($dr['description'])) . '</p>';
                }
                $html .= '</div>';
            }
            
            $html .= '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;">';
            $html .= '<tr><th>Q#</th><th>Rating</th><th>Remarks</th></tr>';
        }
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($a['question_number']) . '</td>';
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
