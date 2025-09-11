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
    $section = 'quality';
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
        header('Location: page6_quality.php');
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
        header('Location: page7_stores.php');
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
    1 => 'How effectively does the organization adhere to the documented inspection plan?',
    2 => 'How effectively are quality documents (e.g., drawings, control plans) maintained and updated?',
    3 => 'How clearly are roles and responsibilities defined within the quality team?',
    4 => 'How well does the organization upgrade inspectors\' skills to meet evolving requirements?',
    5 => 'How well are Kaizen activities sustained over time?',
    6 => 'How well does the organization apply problem-solving techniques (e.g., root cause analysis, 5 Whys) to resolve production-related issues?',
    7 => 'How effectively are instruments calibrated?',
    8 => 'How effectively does the organization apply SPC to monitor and control quality?',
    9 => 'How effectively does the organization handle and close customer complaints?',
    10 => 'How effectively does the organization handle customer and certification audits?'
];

$ratings = [
    1 => [
        '1' => '1: The organization does not follow the inspection plan.',
        '2' => '2: The inspection plan is followed inconsistently or with significant delays.',
        '3' => '3: The inspection plan is followed with occasional lapses or inefficiencies.',
        '4' => '4: The inspection plan is generally adhered to with minor delays.',
        '5' => '5: The organization strictly follows the inspection plan without any deviations.',
        '0' => 'N/A'
    ],
    2 => [
        '1' => '1: Quality documents are not maintained or updated.',
        '2' => '2: Quality documents are updated sporadically with inconsistent versions.',
        '3' => '3: Quality documents are generally maintained, but updates are sometimes delayed.',
        '4' => '4: Quality documents are well-maintained, with periodic updates and version control.',
        '5' => '5: Quality documents are consistently maintained, updated regularly, and version-controlled.',
        '0' => 'N/A'
    ],
    3 => [
        '1' => '1: Roles and responsibilities are unclear or undefined.',
        '2' => '2: Roles and responsibilities are vaguely defined, leading to confusion.',
        '3' => '3: Roles and responsibilities are defined, but some ambiguity remains.',
        '4' => '4: Roles and responsibilities are clearly defined, with minimal confusion.',
        '5' => '5: Roles and responsibilities are fully defined, ensuring clarity and efficiency.',
        '0' => 'N/A'
    ],
    4 => [
        '1' => '1: Inspectors\' skills are not upgraded.',
        '2' => '2: Skill upgrades are rare and not based on systematic needs.',
        '3' => '3: Skill upgrades are conducted, but not regularly or comprehensively.',
        '4' => '4: Skill upgrades are well-planned and implemented on a timely basis.',
        '5' => '5: Inspectors\' skills are continuously upgraded to meet the evolving demands of quality standards.',
        '0' => 'N/A'
    ],
    5 => [
        '1' => '1: Kaizen activities are not sustained.',
        '2' => '2: Kaizen activities are implemented but are not maintained long-term.',
        '3' => '3: Kaizen activities are generally sustained, but with occasional setbacks.',
        '4' => '4: Kaizen activities are well-sustained, with ongoing efforts to ensure continuous improvement.',
        '5' => '5: Kaizen activities are fully integrated into the culture and continuously sustained.',
        '0' => 'N/A'
    ],
    6 => [
        '1' => '1: No structured problem-solving methodology is applied.',
        '2' => '2: Problem-solving techniques are used inconsistently or ineffectively.',
        '3' => '3: Problem-solving techniques are applied, but solutions may not always last long-term.',
        '4' => '4: Problem-solving techniques are applied effectively, resulting in timely and lasting solutions.',
        '5' => '5: Problem-solving techniques, including root cause analysis, are expertly applied, driving continuous improvement.',
        '0' => 'N/A'
    ],
    7 => [
        '1' => '1: Instruments are not calibrated.',
        '2' => '2: Instruments are calibrated infrequently or inconsistently.',
        '3' => '3: Instruments are calibrated on schedule, but some lapses occur.',
        '4' => '4: Instruments are consistently calibrated according to schedule with minor deviations.',
        '5' => '5: Instruments are rigorously calibrated on time with no deviations.',
        '0' => 'N/A'
    ],
    8 => [
        '1' => '1: SPC is not used at all.',
        '2' => '2: SPC is used inconsistently and has limited impact.',
        '3' => '3: SPC is applied, but its usage may not always prevent quality issues.',
        '4' => '4: SPC is used effectively to monitor and control quality.',
        '5' => '5: SPC is expertly utilized, ensuring ongoing control and improvement of quality.',
        '0' => 'N/A'
    ],
    9 => [
        '1' => '1: Customer complaints are not addressed.',
        '2' => '2: Customer complaints are handled, but closures are often delayed.',
        '3' => '3: Customer complaints are generally handled, but closures may take time.',
        '4' => '4: Customer complaints are handled effectively, with timely closures.',
        '5' => '5: Customer complaints are addressed promptly and resolved to the customer\'s satisfaction.',
        '0' => 'N/A'
    ],
    10 => [
        '1' => '1: Audits are not handled or closed.',
        '2' => '2: Audits are conducted, but closures are delayed or incomplete.',
        '3' => '3: Audits are handled effectively but may take time to close.',
        '4' => '4: Audits are handled efficiently, with timely closures.',
        '5' => '5: Audits are expertly managed, with prompt and complete closures.',
        '0' => 'N/A'
    ]
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quality Assessment</title>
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
    <div class="main-title-bg"><h1>Quality Assessment</h1></div>

    <form method="post" enctype="multipart/form-data">
        <div class="question-block">
            <label for="section_description">Description</label>
            <textarea name="section_description" id="section_description" rows="5" placeholder="Enter an overall description for this section..." class="form-control"><?= htmlspecialchars($_SESSION['assessment_data']['quality']['section_description'] ?? '') ?></textarea>
        </div>
        <?php for ($i = 1; $i <= 10; $i++):
            $rating = $_SESSION['assessment_data']['quality']["q{$i}_rating"] ?? '';
            $remarks = $_SESSION['assessment_data']['quality']["q{$i}_remarks"] ?? '';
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
                    <a class="btn btn-outline-secondary" href="page5_prod.php">← Back</a>
                    <button type="submit" name="save_and_fill_again" class="btn btn-secondary">Save & Fill Again</button>
            </div>
            <div class="fb-center">
                    <select class="form-control" onchange="if(this.value) window.location.href=this.value" style="width: 260px;">
                    <option value="">Jump to section…</option>
                    <option value="index.php">Page 1: Details</option>
                    <option value="page2_dwm.php">Page 2: DWM</option>
                    <option value="page3_hrms.php">Page 3: HRMS</option>
                    <option value="page4_ppc.php">Page 4: PPC</option>
                    <option value="page5_prod.php">Page 5: Production</option>
                    <option value="page6_quality.php" selected>Page 6: Quality</option>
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
