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
    $section = 'prod';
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
        $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
        if (trim($desc) !== '') {
            $stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
            $stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, $desc]);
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
        $_SESSION['assessment_data'][$section]['fill_count']++;
        for ($i=1;$i<=10;$i++) {
            unset($_SESSION['assessment_data'][$section]["q{$i}_rating"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_image"]);
        }
        unset($_SESSION['assessment_data'][$section]["section_description"]);
        header('Location: page5_prod.php');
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
        $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
        if (trim($desc) !== '') {
            $stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
            $stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, $desc]);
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
        $_SESSION['assessment_data'][$section]['fill_count']++;
        for ($i=1;$i<=10;$i++) {
            unset($_SESSION['assessment_data'][$section]["q{$i}_rating"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]);
            unset($_SESSION['assessment_data'][$section]["q{$i}_image"]);
        }
        unset($_SESSION['assessment_data'][$section]["section_description"]);
        header('Location: page6_quality.php');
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
        $fill_count = $_SESSION['assessment_data'][$section]['fill_count'];
        // Detect unsaved data
        $has_unsaved = false;
        for ($i=1;$i<=10;$i++) {
            if (isset($_SESSION['assessment_data'][$section]["q{$i}_rating"]) || isset($_SESSION['assessment_data'][$section]["q{$i}_remarks"]) || isset($_SESSION['assessment_data'][$section]["q{$i}_image"])) {
                $has_unsaved = true;
                break;
            }
        }
        if ($has_unsaved || !empty($_SESSION['assessment_data'][$section]["section_description"])) {
            $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
            // Save section description
            $desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
            if (trim($desc) !== '') {
                $stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
                $stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, $desc]);
            }
            // Save answers
            $stmtA = $pdo->prepare("INSERT INTO answers (submission_id, section_name, question_number, rating, remarks, image_path) VALUES (?,?,?,?,?,?)");
            for ($i=1;$i<=10;$i++) {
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
    1 => 'How well does the production department adhere to the production plan and schedule?',
    2 => 'How effectively does the department monitor production progress and take corrective actions when deviations occur?',
    3 => 'How effective is the span of control (number of direct reports) in ensuring adequate supervision and performance management?',
    4 => 'How well does the department implement training programs to upgrade skills and knowledge of production team members?',
    5 => 'How well are 5S principles (Sort, Set in order, Shine, Standardize, Sustain) implemented in the production area?',
    6 => 'How effectively are Kaizen initiatives sustained and integrated into daily operations?',
    7 => 'How well does the production department utilize problem-solving methodologies (e.g., root cause analysis, 5 Whys, PDCA) to address issues?',
    8 => 'How effectively does the production department utilize technology (e.g., ERP systems, automation, production software) to streamline processes?',
    9 => 'How effective are the material handling methods in preventing damage and ensuring efficient flow through the production process?',
    10 => 'How effectively does the production department integrate new products into the existing production process?'
];

$ratings = [
    1 => [
        '1' => '1: Adherence is poor with frequent deviations, resulting in significant disruptions in production.',
        '2' => '2: Adherence is inconsistent, with noticeable deviations from the plan on a regular basis.',
        '3' => '3: Adherence to the plan is generally good, but occasional deviations occur that require corrective action.',
        '4' => '4: The production department adheres well to the production plan, with minimal deviations and proactive adjustments.',
        '5' => '5: The department consistently adheres to the production plan and schedule, ensuring smooth and timely production.',
        '0' => 'N/A'
    ],
    2 => [
        '1' => '1: There is no effective monitoring or corrective action; deviations often go unaddressed.',
        '2' => '2: Monitoring is irregular, and corrective actions are slow or ineffective.',
        '3' => '3: Monitoring is done regularly, but corrective actions are not always timely or fully effective.',
        '4' => '4: Monitoring is effective, and corrective actions are usually timely and resolve deviations.',
        '5' => '5: Monitoring is proactive, and corrective actions are taken immediately to ensure consistent adherence to the production plan.',
        '0' => 'N/A'
    ],
    3 => [
        '1' => '1: The span of control is too wide, leading to inadequate supervision and poor performance management.',
        '2' => '2: The span of control is somewhat wide, causing occasional issues with supervision or performance tracking.',
        '3' => '3: The span of control is reasonable, but there are occasional difficulties in managing all direct reports effectively.',
        '4' => '4: The span of control is well-managed, ensuring adequate supervision and effective performance management.',
        '5' => '5: The span of control is optimized, allowing for excellent supervision and effective performance management across the team.',
        '0' => 'N/A'
    ],
    4 => [
        '1' => '1: No formal training programs are in place, leading to stagnant skill levels.',
        '2' => '2: Training programs exist, but they are infrequent or lack relevance to the team\'s needs.',
        '3' => '3: Training programs are implemented, but there may be delays or gaps in addressing skill needs.',
        '4' => '4: Training programs are implemented regularly and are aligned with team needs and organizational goals.',
        '5' => '5: Continuous, well-targeted training programs are implemented, consistently upgrading skills and improving team performance.',
        '0' => 'N/A'
    ],
    5 => [
        '1' => '1: 5S principles are not implemented, resulting in cluttered and disorganized production areas.',
        '2' => '2: Some 5S principles are applied, but there is little consistency or sustainability.',
        '3' => '3: 5S principles are generally applied, but inconsistencies in sustaining them exist.',
        '4' => '4: 5S principles are effectively implemented and largely sustained in the production area.',
        '5' => '5: 5S principles are fully implemented and sustained, creating a highly organized and efficient production environment.',
        '0' => 'N/A'
    ],
    6 => [
        '1' => '1: Kaizen initiatives are implemented but not sustained, and improvements quickly fade.',
        '2' => '2: Kaizen initiatives are occasionally sustained, but they lack integration into the daily routine.',
        '3' => '3: Kaizen is somewhat sustained, with occasional lapses in integration into daily work.',
        '4' => '4: Kaizen initiatives are well-sustained and integrated into the daily operations of the production department.',
        '5' => '5: Kaizen initiatives are deeply embedded in the department\'s culture, continuously driving improvement.',
        '0' => 'N/A'
    ],
    7 => [
        '1' => '1: No structured problem-solving methodology is applied, leading to unresolved or recurring issues.',
        '2' => '2: Problem-solving techniques are applied inconsistently, with limited impact.',
        '3' => '3: Problem-solving techniques are applied, but there may be occasional inefficiencies or incomplete resolutions.',
        '4' => '4: Problem-solving techniques are effectively applied, resulting in long-term solutions and continuous improvement.',
        '5' => '5: The department excels in using problem-solving methodologies, consistently addressing root causes and implementing sustainable solutions.',
        '0' => 'N/A'
    ],
    8 => [
        '1' => '1: Technology is barely used, resulting in manual processes and inefficiencies.',
        '2' => '2: Technology is used sporadically but has limited impact on process efficiency.',
        '3' => '3: Technology is integrated to some extent, but further improvement is needed to fully streamline processes.',
        '4' => '4: Technology is effectively used to streamline processes, improving productivity and reducing errors.',
        '5' => '5: Technology is fully integrated, driving operational excellence and high levels of automation.',
        '0' => 'N/A'
    ],
    9 => [
        '1' => '1: Material handling methods are inadequate, leading to frequent damage and disruptions in production flow.',
        '2' => '2: Material handling methods are somewhat effective, but issues with damage or inefficiencies in flow still occur.',
        '3' => '3: Material handling methods are generally effective, with occasional issues of damage or delays in the production process.',
        '4' => '4: Material handling methods are well-developed, preventing most damage and ensuring a smooth flow through the production process.',
        '5' => '5: Material handling methods are highly effective, consistently preventing damage and ensuring optimal flow, contributing to high operational efficiency.',
        '0' => 'N/A'
    ],
    10 => [
        '1' => '1: New products are poorly integrated into the existing production process, leading to delays, inefficiencies, and quality issues.',
        '2' => '2: New products are integrated, but the process is often slow and results in some disruption to existing production flows.',
        '3' => '3: New products are generally integrated with minor disruptions or inefficiencies in the existing production process.',
        '4' => '4: New products are effectively integrated with minimal disruptions, maintaining efficient production flow and quality.',
        '5' => '5: The production department integrates new products seamlessly into the existing process, ensuring smooth production with no disruptions.',
        '0' => 'N/A'
    ]
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Assessment</title>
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
    <div class="main-title-bg"><h1>Production Assessment</h1></div>

    <form method="post" enctype="multipart/form-data">
        <div class="question-block">
            <label for="section_description">Description</label>
            <textarea name="section_description" id="section_description" rows="5" placeholder="Enter an overall description for this section..." class="form-control"><?= htmlspecialchars($_SESSION['assessment_data']['prod']['section_description'] ?? '') ?></textarea>
        </div>
        <?php for ($i = 1; $i <= 10; $i++):
            $rating = $_SESSION['assessment_data']['prod']["q{$i}_rating"] ?? '';
            $remarks = $_SESSION['assessment_data']['prod']["q{$i}_remarks"] ?? '';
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
                    <a class="btn btn-outline-secondary" href="page4_ppc.php">← Back</a>
                    <button type="submit" name="save_and_fill_again" class="btn btn-secondary">Save & Fill Again</button>
            </div>
            <div class="fb-center">
                    <select class="form-control" onchange="if(this.value) window.location.href=this.value" style="width: 260px;">
                    <option value="">Jump to section…</option>
                    <option value="index.php">Page 1: Details</option>
                    <option value="page2_dwm.php">Page 2: DWM</option>
                    <option value="page3_hrms.php">Page 3: HRMS</option>
                    <option value="page4_ppc.php">Page 4: PPC</option>
                    <option value="page5_prod.php" selected>Page 5: Production</option>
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
