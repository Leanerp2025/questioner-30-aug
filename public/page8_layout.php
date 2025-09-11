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
    $section = 'layout';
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
        $suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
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
        header('Location: page8_layout.php');
        exit;
    }
    // FINAL SUBMISSION logic
    if (isset($_POST['save_and_submit'])) {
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
        // Detect unsaved data
        $has_unsaved = false;
        for ($i=1;$i<=10;$i++) {
            if (!empty($_SESSION['assessment_data'][$section]["q{$i}_rating"]) || !empty($_SESSION['assessment_data'][$section]["q{$i}_remarks"]) || !empty($_SESSION['assessment_data'][$section]["q{$i}_image"])) {
                $has_unsaved = true;
                break;
            }
        }
        if ($has_unsaved || !empty($_SESSION['assessment_data'][$section]["section_description"])) {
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
        }
        // Only mark submission as finalized
        $stmt = $pdo->prepare("UPDATE submissions SET finalized=1 WHERE id=?");
        $stmt->execute([$submission_id]);
        session_destroy();
        header('Location: index.php?success=1');
        exit;
    }
}

$questions = [
    1 => 'How effectively is the plant layout designed for optimal production flow?',
    2 => 'How efficiently does the layout support accessibility and maintenance of equipment?',
    3 => 'How effectively is the material flow managed between different stages of production?',
    4 => 'How well does the material flow design minimize unnecessary movement and handling?',
    5 => 'How adequate is the material handling equipment for the current production needs?',
    6 => 'How effectively are material handling processes implemented and standardized?',
    7 => 'How effectively is technology used to enhance layout and material handling efficiency?',
    8 => 'How effectively does the material handling system ensure safety for workers?',
    9 => 'How well are ergonomic principles incorporated into material handling processes?',
    10 => 'Based on above, how well are layout and material handling systems integrated for overall operational efficiency?'
];

$ratings = [
    1 => [
        '1' => '1: Poorly designed, causing inefficiencies and bottlenecks.',
        '2' => '2: Functional but with major inefficiencies.',
        '3' => '3: Supports flow but needs improvement.',
        '4' => '4: Well-designed, smooth production flow.',
        '5' => '5: Highly optimized layout, minimizing movement and enhancing productivity.',
        '0' => 'N/A'
    ],
    2 => [
        '1' => '1: Highly challenging accessibility.',
        '2' => '2: Manageable but hinders maintenance.',
        '3' => '3: Adequate, needs improvement.',
        '4' => '4: Easy accessibility and timely maintenance.',
        '5' => '5: Seamless access and efficient maintenance.',
        '0' => 'N/A'
    ],
    3 => [
        '1' => '1: Chaotic, inconsistent, and wasteful.',
        '2' => '2: Partially organized but inefficient.',
        '3' => '3: Generally smooth, with occasional disruptions.',
        '4' => '4: Well-managed with minimal delays.',
        '5' => '5: Seamless and highly optimized material flow.',
        '0' => 'N/A'
    ],
    4 => [
        '1' => '1: Excessive and inefficient.',
        '2' => '2: Managed but redundant.',
        '3' => '3: Mostly efficient, can improve.',
        '4' => '4: Optimized with reduced handling.',
        '5' => '5: Highly efficient, no unnecessary movements.',
        '0' => 'N/A'
    ],
    5 => [
        '1' => '1: Inadequate, causing delays/damage.',
        '2' => '2: Present but insufficient.',
        '3' => '3: Adequate, needs upgrades.',
        '4' => '4: Well-suited to needs.',
        '5' => '5: Highly efficient and fully meets requirements.',
        '0' => 'N/A'
    ],
    6 => [
        '1' => '1: Inconsistent or missing.',
        '2' => '2: Present, not standardized.',
        '3' => '3: Implemented, but inconsistencies remain.',
        '4' => '4: Well-implemented and standardized.',
        '5' => '5: Highly standardized and efficient.',
        '0' => 'N/A'
    ],
    7 => [
        '1' => '1: Not used.',
        '2' => '2: Sparingly used with limited impact.',
        '3' => '3: Effectively used, but needs more integration.',
        '4' => '4: Well-integrated and improves efficiency.',
        '5' => '5: Fully utilized, drives exceptional performance.',
        '0' => 'N/A'
    ],
    8 => [
        '1' => '1: Unsafe, frequent incidents.',
        '2' => '2: Safety measures exist but inconsistent.',
        '3' => '3: Generally safe, some lapses.',
        '4' => '4: Effectively ensures safety.',
        '5' => '5: Fully safe, risk-minimized system.',
        '0' => 'N/A'
    ],
    9 => [
        '1' => '1: Not considered, causes discomfort/injuries.',
        '2' => '2: Partially considered, poorly applied.',
        '3' => '3: Applied but needs improvement.',
        '4' => '4: Effectively incorporated.',
        '5' => '5: Fully integrated for worker comfort and performance.',
        '0' => 'N/A'
    ],
    10 => [
        '1' => '1: Disjointed and inefficient.',
        '2' => '2: Partially aligned, causes operational issues.',
        '3' => '3: Moderately integrated with room for improvement.',
        '4' => '4: Well-integrated with noticeable benefits.',
        '5' => '5: Fully integrated, delivering optimal performance.',
        '0' => 'N/A'
    ]
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layout & Flow Assessment</title>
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
    <div class="main-title-bg"><h1>Layout & Flow Assessment</h1></div>

    <form method="post" enctype="multipart/form-data">
        <div class="question-block">
            <label for="section_description">Description</label>
            <textarea name="section_description" id="section_description" rows="5" placeholder="Enter an overall description for this section..." class="form-control"><?= htmlspecialchars($_SESSION['assessment_data']['layout']['section_description'] ?? '') ?></textarea>
        </div>
        <?php for ($i = 1; $i <= 10; $i++):
            $rating = $_SESSION['assessment_data']['layout']["q{$i}_rating"] ?? '';
            $remarks = $_SESSION['assessment_data']['layout']["q{$i}_remarks"] ?? '';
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
                    <a class="btn btn-outline-secondary" href="page7_stores.php">← Back</a>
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
                    <option value="page6_quality.php">Page 6: Quality</option>
                    <option value="page7_stores.php">Page 7: Stores</option>
                    <option value="page8_layout.php" selected>Page 8: Layout</option>
                </select>
            </div>
            <div class="fb-right">
                <button type="submit" name="save_and_submit" class="btn btn-success">FINAL SUBMISSION</button>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>
