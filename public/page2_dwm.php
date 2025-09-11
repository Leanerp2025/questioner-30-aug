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

// Handle final submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$section = 'dwm';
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
		// Section description storage: insert into section_descriptions table only if description has content
		$desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
		if (isset($_SESSION['assessment_data'][$section]["section_description"]) && trim($desc) !== '') {
			$stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
			$stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, trim($desc)]);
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
		header('Location: page2_dwm.php');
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
		// Only insert section description if it has actual content
		$desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
		if (isset($_SESSION['assessment_data'][$section]["section_description"]) && trim($desc) !== '') {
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
		header('Location: page3_hrms.php');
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
		if ($has_unsaved || (isset($_SESSION['assessment_data'][$section]["section_description"]) && trim($_SESSION['assessment_data'][$section]["section_description"]) !== '')) {
			$suffix = ($fill_count === 1) ? '' : '_' . ($fill_count - 1);
			// Save section description only if it has content
			$desc = $_SESSION['assessment_data'][$section]["section_description"] ?? '';
			if (isset($_SESSION['assessment_data'][$section]["section_description"]) && trim($desc) !== '') {
				$stmtDesc = $pdo->prepare("INSERT INTO section_descriptions (submission_id, section_name, fill_number, description) VALUES (?,?,?,?)");
				$stmtDesc->execute([$submission_id, strtoupper($section), $fill_count, trim($desc)]);
			}
			// Save question answers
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

$dwm_questions = [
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

$dwm_ratings = [
    1 => [
        '1' => '1: Never involved or disengaged.',
        '2' => '2: Occasionally participate but lack consistency or focus.',
        '3' => '3: Regularly participate but with minimal impact.',
        '4' => '4: Actively engaged and contribute to problem-solving.',
        '5' => '5: Fully committed and consistently driving Lean practices.',
        '0' => 'N/A'
    ],
    2 => [
        '1' => '1: No coaching or mentoring provided.',
        '2' => '2: Infrequent coaching with limited impact.',
        '3' => '3: Occasional coaching, moderately effective.',
        '4' => '4: Regular coaching with positive employee feedback.',
        '5' => '5: Consistent, impactful coaching leading to measurable improvements.',
        '0' => 'N/A'
    ],
    3 => [
        '1' => '1: Documents are outdated or unavailable.',
        '2' => '2: Documents are available but rarely used.',
        '3' => '3: Documents are accessible but inconsistently followed.',
        '4' => '4: Documents are up-to-date and mostly adhered to.',
        '5' => '5: Fully up-to-date, easily accessible, and consistently followed.',
        '0' => 'N/A'
    ],
    4 => [
        '1' => '1: Deviations are rarely identified or addressed.',
        '2' => '2: Deviations are occasionally noted but not acted upon.',
        '3' => '3: Deviations are identified but addressed inconsistently.',
        '4' => '4: Most deviations are promptly addressed with corrective actions.',
        '5' => '5: All deviations are immediately identified and effectively resolved.',
        '0' => 'N/A'
    ],
    5 => [
        '1' => '1: Abnormalities are rarely visible or addressed.',
        '2' => '2: Abnormalities are sometimes visible but not acted upon.',
        '3' => '3: Abnormalities are visible but addressed inconsistently.',
        '4' => '4: Most abnormalities are visible and acted upon effectively.',
        '5' => '5: All abnormalities are clearly visible and consistently resolved.',
        '0' => 'N/A'
    ],
    6 => [
        '1' => '1: Problem-solving tools are not used.',
        '2' => '2: Tools are used sporadically without significant impact.',
        '3' => '3: Tools are used but not consistently or effectively.',
        '4' => '4: Tools are regularly used with noticeable improvements.',
        '5' => '5: Tools are systematically applied, leading to sustained improvements.',
        '0' => 'N/A'
    ],
    7 => [
        '1' => '1: Employees are not encouraged to suggest improvements.',
        '2' => '2: Employees occasionally suggest improvements, but they are not implemented.',
        '3' => '3: Employees are somewhat involved in suggesting and implementing improvements.',
        '4' => '4: Employees are actively engaged and frequently contribute to improvements.',
        '5' => '5: Employees are highly empowered, and their suggestions drive measurable improvements.',
        '0' => 'N/A'
    ],
    8 => [
        '1' => '1: KPIs are not reviewed or acted upon.',
        '2' => '2: KPIs are reviewed irregularly, with limited corrective actions.',
        '3' => '3: KPIs are reviewed but corrective actions are inconsistently implemented.',
        '4' => '4: KPIs are regularly reviewed, with effective corrective actions taken.',
        '5' => '5: KPIs are systematically reviewed, driving consistent corrective actions.',
        '0' => 'N/A'
    ],
    9 => [
        '1' => '1: No structured review mechanism exists.',
        '2' => '2: Review mechanisms exist but are poorly structured or ineffective.',
        '3' => '3: A structured review mechanism exists but is inconsistently followed.',
        '4' => '4: Review mechanisms are well-structured and mostly adhered to.',
        '5' => '5: A robust review structure is fully implemented, consistently followed, and highly effective.',
        '0' => 'N/A'
    ],
    10 => [
        '1' => '1: KPIs are poorly defined and irrelevant to objectives.',
        '2' => '2: KPIs are partially defined but lack coverage of critical areas.',
        '3' => '3: KPIs are adequately defined but miss some key objectives.',
        '4' => '4: KPIs are well-defined, covering most critical areas.',
        '5' => '5: KPIs are highly comprehensive, relevant, and aligned with manufacturing goals.',
        '0' => 'N/A'
    ]
];
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>DWM Assessment</title>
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
	<div class="main-title-bg"><h1>Daily Management System Assessment</h1></div>

	<form method="post" enctype="multipart/form-data">
        <div class="question-block">
            <label for="section_description">Description</label>
            <textarea name="section_description" id="section_description" rows="5" placeholder="Enter an overall description for this section..." class="form-control"><?= htmlspecialchars($_SESSION['assessment_data']['dwm']['section_description'] ?? '') ?></textarea>
        </div>

		<?php for ($i = 1; $i <= 10; $i++):
            $rating = $_SESSION['assessment_data']['dwm']["q{$i}_rating"] ?? '';
            $remarks = $_SESSION['assessment_data']['dwm']["q{$i}_remarks"] ?? '';
        ?>
		<div class="question-block">
			<b>Question <?= $i ?>: <?= htmlspecialchars($dwm_questions[$i]) ?></b>
			<span>Rating Options:</span>
			<div class="rating-options">
                <?php foreach ($dwm_ratings[$i] as $value => $label): ?>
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
				    <a class="btn btn-outline-secondary" href="index.php">← Back to Details</a>
                    <button type="submit" name="save_and_fill_again" class="btn btn-secondary">Save & Fill Again</button>
                </div>
                <div class="fb-center">
                    <select class="form-control" onchange="if(this.value) window.location.href=this.value" style="width: 260px;">
                        <option value="">Jump to section…</option>
                        <option value="index.php">Page 1: Details</option>
                        <option value="page2_dwm.php" selected>Page 2: DWM</option>
                        <option value="page3_hrms.php">Page 3: HRMS</option>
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