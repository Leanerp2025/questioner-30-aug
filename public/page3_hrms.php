<?php
require_once __DIR__ . '/../lib/bootstrap.php';

// Check if the user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

ensure_schema();
if (empty($_SESSION['assessment_data']['organization_name'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = 'hrms';
    if (!isset($_SESSION['assessment_data'][$section])) $_SESSION['assessment_data'][$section] = [];
    if (!isset($_SESSION['assessment_data'][$section]['fill_count'])) $_SESSION['assessment_data'][$section]['fill_count'] = 1;
    $fill_count = $_SESSION['assessment_data'][$section]['fill_count'];
    if (isset($_POST["section_description"])) $_SESSION['assessment_data'][$section]["section_description"] = $_POST["section_description"];
    for ($i=1;$i<=10;$i++) {
        if (isset($_POST["q{$i}_rating"])) $_SESSION['assessment_data'][$section]["q{$i}_rating"] = $_POST["q{$i}_rating"];
        if (isset($_POST["q{$i}_remarks"])) $_SESSION['assessment_data'][$section]["q{$i}_remarks"] = $_POST["q{$i}_remarks"];
    }
    // handle images
    for ($i=1;$i<=10;$i++) {
        $field = "q{$i}_image";
        if (isset($_FILES[$field]) && is_uploaded_file($_FILES[$field]['tmp_name'])) {
            $ext = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
            $ext = preg_replace('/[^a-zA-Z0-9]/','',$ext);
            
            // Create organized folder structure: submission_id_membername/section/q_number
            $submission_id = $_SESSION['temp_submission_id'] ?? 'temp';
            $member_name = $_SESSION['assessment_data']['name'] ?? 'unknown';
            $member_name = preg_replace('/[^a-zA-Z0-9]/','_',$member_name); // Sanitize member name for folder
            
            // Determine the question number suffix based on current fill count
            $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
            $question_number = ($suffix === '') ? $i : $i . $suffix;
            
            $dir = __DIR__ . '/../uploads/' . $submission_id . '_' . $member_name . '/' . $section . '/q' . $question_number . '/';
            if (!is_dir($dir)) { mkdir($dir, 0777, true); }
            $filename = date('Ymd_His') . '_' . uniqid() . ($ext?'.'.$ext:'');
            $dest = $dir . $filename;
            if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
                $_SESSION['assessment_data'][$section]["q{$i}_image"] = 'uploads/' . $submission_id . '_' . $member_name . '/' . $section . '/q' . $question_number . '/' . $filename;
            }
        }
    }
    // Save & Fill Again logic
    if (isset($_POST['save_and_fill_again'])) {
        $pdo = db();
        ensure_schema();
        // Ensure submission exists
        if (!isset($_SESSION['temp_submission_id'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (organization_name, location, assessment_date, name, designation) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['assessment_data']['organization_name'] ?? '',
                $_SESSION['assessment_data']['location'] ?? '',
                $_SESSION['assessment_data']['assessment_date'] ?? date('Y-m-d'),
                $_SESSION['assessment_data']['name'] ?? '', $_SESSION['assessment_data']['designation'] ?? '',
                
            ]);
            $_SESSION['temp_submission_id'] = $pdo->lastInsertId();
        }
        $submission_id = $_SESSION['temp_submission_id'];
        // Determine suffix for this fill
        $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
        // Section description storage
        $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
        if (trim($desc) !== '') {
            $stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
            $stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, $desc]);
        }
        // Save each question for this fill
        $stmtA = $pdo->prepare("INSERT INTO answers (submission_id, section_name, question_number, rating, remarks, image_path) VALUES (?,?,?,?,?,?)");
        for ($i=1;$i<=10;$i++) {
            $r = $_SESSION['assessment_data'][$section]["q{$i}_rating"] ?? null;
            $rm = $_SESSION['assessment_data'][$section]["q{$i}_remarks"] ?? '';
            $img = $_SESSION['assessment_data'][$section]["q{$i}_image"] ?? '';
            if ($r !== null || trim($rm) !== '' || $img !== '') {
                $qn = ($suffix === '') ? "$i" : "{$i}{$suffix}";
                $stmtA->execute([$submission_id, strtoupper($section), $qn, $r !== null ? (int)$r : null, $rm, $img]);
            }
        }
        // Increment fill count
        $_SESSION['assessment_data'][$section]['fill_count']++;
        // Clear form data for next fill
        for ($i=1;$i<=10;$i++) {
            unset($_SESSION['assessment_data'][$section]["q{$i}_rating"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_image"]);
        }
        unset($_SESSION['assessment_data'][$section]["section_description"]);
        header('Location: page3_hrms.php');
        exit;
    }
    // Save & Continue logic
    if (isset($_POST['save_and_continue'])) {
        $pdo = db();
        ensure_schema();
        if (!isset($_SESSION['temp_submission_id'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (organization_name, location, assessment_date, name, designation) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['assessment_data']['organization_name'] ?? '',
                $_SESSION['assessment_data']['location'] ?? '',
                $_SESSION['assessment_data']['assessment_date'] ?? date('Y-m-d'),
                $_SESSION['assessment_data']['name'] ?? '', $_SESSION['assessment_data']['designation'] ?? '',
                
            ]);
            $_SESSION['temp_submission_id'] = $pdo->lastInsertId();
        }
        $submission_id = $_SESSION['temp_submission_id'];
        // Determine suffix for this fill
        $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
        $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
        if (trim($desc) !== '') {
            $desc_qn = ($suffix === '') ? '0' : '0' . $suffix;
            $stmtA = $pdo->prepare("INSERT INTO answers (submission_id, section_name, question_number, rating, remarks, image_path) VALUES (?,?,?,?,?,?)");
            $stmtA->execute([$submission_id, strtoupper($section), $desc_qn, null, '', '']);
        }
        $stmtA = $pdo->prepare("INSERT INTO answers (submission_id, section_name, question_number, rating, remarks, image_path) VALUES (?,?,?,?,?,?)");
        for ($i=1;$i<=10;$i++) {
            $r = $_SESSION['assessment_data'][$section]["q{$i}_rating"] ?? null;
            $rm = $_SESSION['assessment_data'][$section]["q{$i}_remarks"] ?? '';
            $img = $_SESSION['assessment_data'][$section]["q{$i}_image"] ?? '';
            if ($r !== null || trim($rm) !== '' || $img !== '') {
                $qn = ($suffix === '') ? "$i" : "{$i}{$suffix}";
                $stmtA->execute([$submission_id, strtoupper($section), $qn, $r !== null ? (int)$r : null, $rm, $img]);
            }
        }
        // Increment fill count
        $_SESSION['assessment_data'][$section]['fill_count']++;
        // Clear form data for next fill
        for ($i=1;$i<=10;$i++) {
            unset($_SESSION['assessment_data'][$section]["q{$i}_rating"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_image"]);
        }
        unset($_SESSION['assessment_data'][$section]["section_description"]);
        header('Location: page4_ppc.php');
        exit;
    }
    // FINAL SUBMISSION logic
    if (isset($_POST['save_and_submit'])) {
        $pdo = db();
        ensure_schema();
        // Ensure submission exists
        if (!isset($_SESSION['temp_submission_id'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (organization_name, location, assessment_date, name, designation) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['assessment_data']['organization_name'] ?? '',
                $_SESSION['assessment_data']['location'] ?? '',
                $_SESSION['assessment_data']['assessment_date'] ?? date('Y-m-d'),
                $_SESSION['assessment_data']['name'] ?? '', $_SESSION['assessment_data']['designation'] ?? '',
                
            ]);
            $_SESSION['temp_submission_id'] = $pdo->lastInsertId();
        }
        $submission_id = $_SESSION['temp_submission_id'];
        // Detect unsaved data
        $has_unsaved = false;
        for ($i = 1; $i <= 10; $i++) {
            if (isset($_SESSION['assessment_data'][$section]["q{$i}_rating"]) || isset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]) || isset($_SESSION['assessment_data'][$section]["q{$i}_image"])) {
                $has_unsaved = true;
                break;
            }
        }
        if ($has_unsaved || !empty($_SESSION['assessment_data'][$section]["section_description"])) {
            $fill_count = $_SESSION['assessment_data'][$section]['fill_count'];
            $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
            // Save section description
            $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
            if (trim($desc) !== '') {
                $stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
                $stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, $desc]);
            }
            // Save answers
            $stmtA = $pdo->prepare("INSERT INTO answers (submission_id, section_name, question_number, rating, remarks, image_path) VALUES (?,?,?,?,?,?)");
            for ($i = 1; $i <= 10; $i++) {
                $r = $_SESSION['assessment_data'][$section]["q{$i}_rating"] ?? null;
                $rm = $_SESSION['assessment_data'][$section]["q{$i}_remarks"] ?? '';
                $img = $_SESSION['assessment_data'][$section]["q{$i}_image"] ?? '';
                if ($r !== null || trim($rm) !== '' || trim($img) !== '') {
                    $qn = ($suffix === '') ? (string)$i : "{$i}{$suffix}";
                    $stmtA->execute([$submission_id, strtoupper($section), $qn, $r !== null ? (int)$r : null, $rm, $img]);
                }
            }
            $_SESSION['assessment_data'][$section]['fill_count']++;
        }
        // Redirect to submit.php for final submission processing
		header('Location: submit.php');
		exit;
    }
}

$questions = [
    1 => 'Are the roles and responsibilities for each position in the organization clearly defined and documented?',
    2 => 'How effectively are employees made aware of their specific job roles and responsibilities?',
    3 => 'Does the organization provide regular and structured training programs tailored to the needs of the manufacturing sector?',
    4 => 'How effectively does the training cover both technical and soft skills relevant to employees\' roles?',
    5 => 'How effectively are the results of skills evaluations used to address gaps or promote career growth?',
    6 => 'Are employees\' performance metrics aligned with organizational goals and manufacturing KPIs?',
    7 => 'How effectively does the performance management system identify and support underperforming employees?',
    8 => 'How well does the rewards and recognition program incentivize employees to achieve and exceed performance expectations?',
    9 => 'Does the organization have a clear succession plan to ensure leadership and key roles are filled without disruption?',
    10 => 'How effectively are high-potential employees identified and developed for future leadership roles?'
];

$ratings = [
    1 => [
        '1' => '1: No clear definitions or documentation of roles and responsibilities.',
        '2' => '2: Roles and responsibilities are somewhat defined, but documentation is incomplete or unclear.',
        '3' => '3: Roles and responsibilities are defined and documented but may lack clarity or full coverage for all positions.',
        '4' => '4: Roles and responsibilities are well-defined and documented for all positions, with minimal ambiguity.',
        '5' => '5: All roles and responsibilities are perfectly defined, documented, and easy to understand for all employees.',
        '0' => 'N/A'
    ],
    2 => [
        '1' => '1: Employees have little or no awareness of their roles or responsibilities.',
        '2' => '2: There is some communication of roles, but employees often lack clarity.',
        '3' => '3: Most employees are aware of their roles and responsibilities, though there may be some misunderstandings.',
        '4' => '4: Employees are generally aware of their roles and responsibilities, with clear communication in place.',
        '5' => '5: Employees have full clarity and understanding of their roles and responsibilities, with consistent communication.',
        '0' => 'N/A'
    ],
    3 => [
        '1' => '1: No regular or structured training programs are provided.',
        '2' => '2: Limited or unstructured training programs are provided, with little relevance to the manufacturing sector.',
        '3' => '3: Regular training programs are provided but may not fully meet the sector\'s needs.',
        '4' => '4: Structured and regular training programs are aligned with the needs of the manufacturing sector, with good coverage.',
        '5' => '5: Comprehensive, structured, and highly relevant training programs are consistently provided, addressing all key needs of the sector.',
        '0' => 'N/A'
    ],
    4 => [
        '1' => '1: Training focuses solely on technical skills or not at all; soft skills are neglected.',
        '2' => '2: Training addresses some technical or soft skills but lacks balance or depth.',
        '3' => '3: Training covers both technical and soft skills but may not address all aspects in depth.',
        '4' => '4: Training covers both technical and soft skills effectively, with balanced attention to both.',
        '5' => '5: Training thoroughly addresses both technical and soft skills with comprehensive depth and relevance.',
        '0' => 'N/A'
    ],
    5 => [
        '1' => '1: Results of evaluations are not used to address skills gaps or career development.',
        '2' => '2: Results are somewhat used but lack follow-up or concrete actions for improvement.',
        '3' => '3: Results are used to identify gaps, but actions to address them are inconsistent or not fully effective.',
        '4' => '4: Results are effectively used to identify and address gaps, with clear actions taken for career growth.',
        '5' => '5: Evaluation results are expertly leveraged to drive targeted development plans, bridging gaps and promoting career growth.',
        '0' => 'N/A'
    ],
    6 => [
        '1' => '1: No alignment between performance metrics and organizational goals.',
        '2' => '2: Some performance metrics are aligned, but they don\'t fully reflect organizational goals or manufacturing KPIs.',
        '3' => '3: Most performance metrics are aligned, but some gaps exist with manufacturing KPIs.',
        '4' => '4: Performance metrics are largely aligned with organizational goals and manufacturing KPIs, with minor discrepancies.',
        '5' => '5: Performance metrics are fully aligned with organizational goals and manufacturing KPIs, driving excellence across the organization.',
        '0' => 'N/A'
    ],
    7 => [
        '1' => '1: The system does not identify or support underperforming employees.',
        '2' => '2: The system identifies underperformance but provides minimal support for improvement.',
        '3' => '3: Underperforming employees are identified, but the support provided is inconsistent or lacks follow-up.',
        '4' => '4: The system effectively identifies and provides support to underperforming employees, with clear improvement actions.',
        '5' => '5: The system excels in identifying underperformance and provides comprehensive, consistent support to improve employee performance.',
        '0' => 'N/A'
    ],
    8 => [
        '1' => '1: No rewards or recognition program in place.',
        '2' => '2: Rewards and recognition are limited, with little impact on performance.',
        '3' => '3: Rewards and recognition are offered, but they don\'t consistently motivate high performance.',
        '4' => '4: The program effectively incentivizes employees to exceed performance expectations, with meaningful rewards.',
        '5' => '5: The program excellently motivates employees, driving exceptional performance through frequent and meaningful rewards.',
        '0' => 'N/A'
    ],
    9 => [
        '1' => '1: No succession planning is in place.',
        '2' => '2: There is a basic succession plan, but it lacks clarity or depth.',
        '3' => '3: A succession plan exists but may not cover all key roles or provide sufficient detail.',
        '4' => '4: A clear and detailed succession plan exists for key roles, with a focus on leadership.',
        '5' => '5: The organization has an exemplary succession plan, ensuring all key roles are seamlessly filled, with a focus on leadership continuity.',
        '0' => 'N/A'
    ],
    10 => [
        '1' => '1: High-potential employees are not identified or developed.',
        '2' => '2: The identification and development of high-potential employees is inconsistent or insufficient.',
        '3' => '3: High-potential employees are identified, but development opportunities may be limited or not fully aligned with leadership roles.',
        '4' => '4: High-potential employees are effectively identified and developed, with clear career pathways to leadership roles.',
        '5' => '5: The organization excels in identifying and developing high-potential employees, ensuring a robust pipeline for leadership roles.',
        '0' => 'N/A'
    ]
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HRMS Assessment</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary: #0d6efd;
        --secondary: #6c757d;
        --success: #198754;
        --light: #f8f9fa;
        --dark: #212529;
        --white: #ffffff;
        --border-color: #dee2e6;
        --shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        --border-radius: 0.375rem;
    }
    body {
        margin: 0;
        font-family: 'Inter', sans-serif;
        background-color: #eef2f9;
        color: var(--dark);
        line-height: 1.6;
    }
    .sticky-banner {
        position: sticky;
        top: 0;
        background-color: var(--white);
        padding: 1rem 2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        z-index: 1000;
        box-shadow: var(--shadow-sm);
        border-bottom: 1px solid var(--border-color);
    }
    .banner-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .logo-img {
        height: 40px;
        border-radius: 4px;
    }
    .banner-title {
        font-weight: 600;
        font-size: 1.25rem;
    }
    .container {
        max-width: 960px;
        margin: 1.5rem auto;
        padding: 0 1rem;
        padding-bottom: 120px; /* Space for floating bar */
    }
    .main-title-bg {
        background-color: var(--primary);
        color: var(--white);
        padding: 1.5rem;
        border-radius: var(--border-radius);
        margin-bottom: 2rem;
        text-align: center;
    }
    .main-title-bg h1 {
        margin: 0;
        font-size: 1.75rem;
    }
    .question-block {
        background: var(--white);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-sm);
    }
    .question-block b {
        display: block;
        margin-bottom: 1rem;
        font-size: 1.1rem;
    }
    .question-block > span {
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: block;
    }
    .rating-options {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }
    .rating-options label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
    }
    .form-control {
        display: block;
        width: 100%;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        font-weight: 400;
        line-height: 1.5;
        color: var(--dark);
        background-color: var(--white);
        background-clip: padding-box;
        border: 1px solid var(--border-color);
        appearance: none;
        border-radius: var(--border-radius);
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .form-control:focus {
        border-color: #86b7fe;
        outline: 0;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    textarea.form-control {
        margin-top: 0.5rem;
    }
    label {
        font-weight: 600;
    }
    /* Buttons */
    .btn {
        display: inline-block;
        font-weight: 600;
        line-height: 1.5;
        color: var(--dark);
        text-align: center;
        text-decoration: none;
        vertical-align: middle;
        cursor: pointer;
        user-select: none;
        background-color: transparent;
        border: 1px solid transparent;
        padding: 0.75rem 1.25rem;
        font-size: 1rem;
        border-radius: var(--border-radius);
        transition: all 0.15s ease-in-out;
    }
    .btn-primary {
        color: #fff;
        background-color: var(--primary);
        border-color: var(--primary);
    }
    .btn-primary:hover {
        background-color: #0b5ed7;
        border-color: #0a58ca;
    }
    .btn-secondary {
        color: #fff;
        background-color: var(--secondary);
        border-color: var(--secondary);
    }
    .btn-secondary:hover {
        background-color: #5c636a;
        border-color: #565e64;
    }
    .btn-outline-secondary {
        color: var(--secondary);
        border-color: var(--secondary);
    }
    .btn-outline-secondary:hover {
        color: #fff;
        background-color: var(--secondary);
    }
    .btn-success {
        color: #fff;
        background-color: var(--success);
        border-color: var(--success);
    }
    /* Floating Bar */
    .floating-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 1rem;
        background-color: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(5px);
        border-top: 1px solid var(--border-color);
        box-shadow: 0 -0.25rem 0.5rem rgba(0, 0, 0, 0.05);
        z-index: 100;
    }
    .floating-bar-inner {
        max-width: 960px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .floating-bar .fb-right {
      display: flex;
      gap: 0.75rem;
      align-items: center;
    }
    .question-block textarea.form-control,
    .question-block input[type="file"].form-control {
        width: 70%;
    }
    
    /* Description textarea should fit background padding better */
    .question-block:first-child textarea.form-control {
        width: calc(100% - 3rem); /* Account for left and right padding */
        max-width: 100%;
    }
    </style>
</head>
<body>

<div class="sticky-banner">
    <div class="banner-left">
        <img src="logo/lean on us without BG.png" alt="Lean On Us Logo" class="logo-img">
        <span class="banner-title">Lean On Us Business Excellence Assessment</span>
        <img src="logo/leanerp without BG.png" alt="LeanERP Logo" class="logo-img">
        </div>
</div>

<div class="container">
    <div class="main-title-bg"><h1>Human Resource Management Assessment</h1></div>

    <form method="post" enctype="multipart/form-data">
        <div class="question-block">
            <label for="section_description">Description</label>
            <textarea name="section_description" id="section_description" rows="5" placeholder="Enter an overall description for this section..." class="form-control"><?= htmlspecialchars($_SESSION['assessment_data']['hrms']['section_description'] ?? '') ?></textarea>
        </div>
        <?php for ($i = 1; $i <= 10; $i++):
            $rating = $_SESSION['assessment_data']['hrms']["q{$i}_rating"] ?? '';
            $remarks = $_SESSION['assessment_data']['hrms']["q{$i}_remarks"] ?? '';
        ?>
        <div class="question-block">
            <b>Question <?= $i ?>: <?= htmlspecialchars($questions[$i]) ?></b>
            <span>Rating Options:</span>
            <div class="rating-options">
                <?php foreach ($ratings[$i] as $value => $label): ?>
                <label>
                    <input type="radio" name="q<?= $i ?>_rating" value="<?= $value ?>" <?= $rating === $value ? 'checked' : '' ?> required>
                    <span><?= htmlspecialchars($label) ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <label for="q<?= $i ?>_image">Upload Image (optional):</label>
            <input type="file" id="q<?= $i ?>_image" name="q<?= $i ?>_image" accept="image/*" class="form-control">

            <label for="q<?= $i ?>_remarks">Remarks:</label>
            <textarea name="q<?= $i ?>_remarks" id="q<?= $i ?>_remarks" rows="3" placeholder="Your comments..." class="form-control"><?= htmlspecialchars($remarks) ?></textarea>
        </div>
<?php endfor; ?>
        
        <div class="floating-bar">
            <div class="floating-bar-inner">
                <div class="fb-left" style="display: flex; gap: 0.75rem; align-items: center;">
                    <a class="btn btn-outline-secondary" href="page2_dwm.php">← Back</a>
                    <button type="submit" name="save_and_fill_again" class="btn btn-secondary">Save & Fill Again</button>
            </div>
            <div class="fb-center">
                    <select class="form-control" onchange="if(this.value) window.location.href=this.value" style="width: 260px;">
                    <option value="">Jump to section…</option>
                    <option value="index.php">Page 1: Details</option>
                    <option value="page2_dwm.php">Page 2: DWM</option>
                    <option value="page3_hrms.php" selected>Page 3: HRMS</option>
                    <option value="page4_ppc.php">Page 4: PPC</option>
                    <option value="page5_prod.php">Page 5: Production</option>
                    <option value="page6_quality.php">Page 6: Quality</option>
                    <option value="page7_stores.php">Page 7: Stores</option>
                    <option value="page8_layout.php">Page 8: Layout</option>
                </select>
            </div>
            <div class="fb-right">
                    <button type="submit" name="save_and_continue" class="btn btn-primary">Save & Continue →</button>
                <button type="submit" name="save_and_submit" class="btn btn-success">FINAL SUBMISSION</button>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>


