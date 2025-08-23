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
$html .= '<b>Submitted At:</b> ' . htmlspecialchars($sub['submitted_at']) . '<br>';
// General Details
if (!empty($sub['general_details'])) {
    $gd = json_decode($sub['general_details'], true);
    if ($gd) {
        $html .= '<h4>General Details</h4><ul>';
        foreach ($gd as $k => $v) {
            $html .= '<li><b>' . htmlspecialchars(ucwords(str_replace('_',' ', $k))) . ':</b> ' . nl2br(htmlspecialchars($v)) . '</li>';
        }
        $html .= '</ul>';
    }
}
// Meeting Members
if (!empty($sub['meeting_members'])) {
    $mm = json_decode($sub['meeting_members'], true);
    if ($mm && is_array($mm)) {
        $html .= '<h4>Meeting Members</h4><ul>';
        foreach ($mm as $m) {
            $html .= '<li>' . htmlspecialchars($m['name'] ?? '') . ' <small>(' . htmlspecialchars($m['designation'] ?? '') . ')</small></li>';
        }
        $html .= '</ul>';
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
            $html .= '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;">';
            $html .= '<tr><th>Q#</th><th>Rating</th><th>Remarks</th><th>Description</th></tr>';
        }
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($a['question_number']) . '</td>';
        $html .= '<td>' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '-') . '</td>';
        $html .= '<td>' . nl2br(htmlspecialchars($a['remarks'])) . '</td>';
        $html .= '<td>' . nl2br(htmlspecialchars($a['description'])) . '</td>';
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
