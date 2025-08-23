<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../lib/bootstrap.php';
ensure_schema();

// if a new assessment is started, clear session
if (isset($_GET['new'])) {
    $_SESSION = [];
    session_destroy();
    session_start();
}


if (!isset($_SESSION['assessment_data'])) {
    $_SESSION['assessment_data'] = [];
}

$errors = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- Validation ---
    if (empty($_POST['organization_name'])) {
        $errors[] = "Organization Name is required.";
    }
    if (empty($_POST['assessment_date'])) {
        $errors[] = "Assessment Date is required.";
    }
    if (empty($_POST['member_name']) || empty(array_filter($_POST['member_name']))) {
        $errors[] = "At least one Member Name is required.";
    }

    // --- Process if valid ---
    if (empty($errors)) {
        // Save to session only
        $_SESSION['assessment_data']['organization_name'] = $_POST['organization_name'] ?? '';
        $_SESSION['assessment_data']['assessment_date'] = $_POST['assessment_date'] ?? date('Y-m-d');
        $_SESSION['assessment_data']['location'] = $_POST['location'] ?? '';

        // Store meeting members
        $_SESSION['assessment_data']['meeting_members'] = [];
        if (isset($_POST['member_name'])) {
            foreach ($_POST['member_name'] as $key => $name) {
                if (!empty($name)) {
                    $_SESSION['assessment_data']['meeting_members'][] = [
                        'name' => $name,
                        'designation' => $_POST['member_designation'][$key] ?? ''
                    ];
                }
            }
        }
        // Correctly read general details from the $_POST['general_details'] array
        $_SESSION['assessment_data']['general_details'] = [];
        if (isset($_POST['general_details']) && is_array($_POST['general_details'])) {
            foreach ($_POST['general_details'] as $key => $value) {
                $_SESSION['assessment_data']['general_details'][$key] = $value;
            }
        }
        // Create a submission in the database if not already present
        require_once '../lib/bootstrap.php';
        ensure_schema();
        $pdo = db();
        if (!isset($_SESSION['temp_submission_id'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (organization_name, location, assessment_date, meeting_members, general_details) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['assessment_data']['organization_name'],
                $_SESSION['assessment_data']['location'],
                $_SESSION['assessment_data']['assessment_date'],
                json_encode($_SESSION['assessment_data']['meeting_members']),
                json_encode($_SESSION['assessment_data']['general_details'])
            ]);
            $_SESSION['temp_submission_id'] = $pdo->lastInsertId();
        }
        header("Location: page2_dwm.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<title>Assessment - Start</title>
	<link rel="stylesheet" href="assets/style.css">
	<style>
        .header .title {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }
        .header .title .left-side {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
	</style>
</head>
<body>

<div class="container">
	<header class="header">
	<div class="title">
            <div class="left-side">
			    <img src="logo/Lean On Us.jpeg" alt="Logo" style="height: 40px; border-radius: 4px;">
		<div>
				    <h2>Business Excellence Assessment</h2>
				    <p>Page 1 of 8 • Assessment details</p>
			    </div>
                <img src="logo/LeanERP.jpeg" alt="LeanERP Logo" style="height: 40px; border-radius: 4px;">
		</div>
	</div>
	<div class="progress"><div class="bar" style="width:12.5%"></div></div>
	</header>

	<main class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1 class="main-title">Assessment Details</h1>
            <!-- Removed Start New Assessment button -->
</div>
		<form action="index.php" method="post">
			<style>
				.form-control {
					max-width: 480px;
				}
			</style>

			<?php if (!empty($errors)): ?>
			<div style="padding: 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: 0.375rem; color: #842029; background-color: #f8d7da; border-color: #f5c2c7;">
				<strong>Please correct the following errors:</strong>
				<ul style="margin-top: 0.5rem; padding-left: 1.5rem; margin-bottom: 0;">
					<?php foreach ($errors as $error): ?>
						<li><?php echo htmlspecialchars($error); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
			
			<div class="form-grid">
				<div class="form-group" style="grid-column: 1 / -1;">
					<label class="form-label" for="org_name">Organization Name <span style="color: #dc3545;">*</span></label>
					<input id="org_name" class="form-control" name="organization_name" required>
				</div>
				<div class="form-group" style="grid-column: 1 / -1;">
					<label class="form-label" for="assess_date">Assessment Date <span style="color: #dc3545;">*</span></label>
					<input id="assess_date" class="form-control" type="date" name="assessment_date" value="<?php echo date('Y-m-d'); ?>" required>
				</div>
				<div class="form-group" style="grid-column: 1 / -1;">
					<label class="form-label" for="location">Location</label>
					<input id="location" class="form-control" name="location">
				</div>
</div>

			<hr style="margin: 2rem 0; border: 0; border-top: 1px solid var(--border-color);">

			<h3>Meeting Members</h3>
			<style> /* Small component-specific style */
				.member-row{display:grid;grid-template-columns:1fr auto;gap:1rem;margin-bottom:1rem;align-items:flex-end;}
			</style>
			<div id="members-container">
				<div class="member-row">
			<div>
						<div class="form-group">
							<label class="form-label">Name <span style="color: #dc3545;">*</span></label>
							<input class="form-control" name="member_name[]" placeholder="Full Name" required>
						</div>
						<div class="form-group">
							<label class="form-label">Designation</label>
							<input class="form-control" name="member_designation[]" placeholder="e.g. CEO, Plant Head">
			</div>
			</div>
					<button type="button" class="btn btn-outline-secondary remove-member" style="display:none;margin-bottom:1rem;">Remove</button>
			</div>
		</div>
			<button id="add-member" type="button" class="btn btn-outline-secondary">+ Add Member</button>

			<hr style="margin: 2rem 0; border: 0; border-top: 1px solid var(--border-color);">

			<h3>GENERAL DETAILS</h3>
			<div>
				<div class="form-group">
					<label class="form-label">Company Name</label>
					<textarea class="form-control" name="general_details[company_name]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Annual turnover</label>
					<textarea class="form-control" name="general_details[annual_turnover]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Number of units</label>
					<textarea class="form-control" name="general_details[number_of_units]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Company type</label>
					<textarea class="form-control" name="general_details[company_type]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Plant Capacity</label>
					<textarea class="form-control" name="general_details[plant_capacity]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Total Manpower</label>
					<textarea class="form-control" name="general_details[total_manpower]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Operating hours</label>
					<textarea class="form-control" name="general_details[operating_hours]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">No of Dept</label>
					<textarea class="form-control" name="general_details[no_of_dept]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">O.T Policy</label>
					<textarea class="form-control" name="general_details[ot_policy]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Incentive policy</label>
					<textarea class="form-control" name="general_details[incentive_policy]" rows="1"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Vision</label>
					<textarea class="form-control" name="general_details[vision]" rows="2"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Mission</label>
					<textarea class="form-control" name="general_details[mission]" rows="2"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Major Customers</label>
					<textarea class="form-control" name="general_details[major_customers]" rows="2"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Major Products</label>
					<textarea class="form-control" name="general_details[major_products]" rows="2"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Required Area of Improvements</label>
					<textarea class="form-control" name="general_details[required_improvements]" rows="3"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Current projects undertaken</label>
					<textarea class="form-control" name="general_details[current_projects]" rows="3"></textarea>
				</div>
				<div class="form-group">
					<label class="form-label">Plan for Expansion</label>
					<textarea class="form-control" name="general_details[expansion_plan]" rows="3"></textarea>
			</div>
				<div class="form-group">
					<label class="form-label">Usage of ERP</label>
					<textarea class="form-control" name="general_details[erp_usage]" rows="2"></textarea>
			</div>
		</div>

		<div class="floating-bar">
				<div class="floating-bar-inner">
					<div class="fb-left"></div>
					<div class="fb-right">
			<button class="btn btn-primary" type="submit">Continue →</button>
					</div>
				</div>
		</div>
	</form>
<!-- All Previous Assessments Button and Modal -->
<div style="margin:2rem 0; text-align:center;">
    <button class="btn btn-primary" onclick="showAllAssessments()">All Previous Assessments</button>
</div>
<div id="all-assessments-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:9999;overflow:auto;">
    <div style="background:#fff;padding:2rem;border-radius:8px;max-width:95vw;max-height:95vh;overflow:auto;position:relative;">
        <button onclick="document.getElementById('all-assessments-modal').style.display='none'" style="position:absolute;top:1rem;right:1rem;font-size:1.5rem;">&times;</button>
        <div id="all-assessments-content">Loading...</div>
    </div>
</div>
<script>
function showAllAssessments() {
    document.getElementById('all-assessments-modal').style.display = 'flex';
    fetch('all_assessments.php')
        .then(r => r.text())
        .then(html => {
            document.getElementById('all-assessments-content').innerHTML = html;
        });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
window.showGraph = function(id) {
    document.getElementById('graph-modal').style.display = 'flex';
    fetch('submission_graph.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            const ctx = document.getElementById('graph-canvas').getContext('2d');
            if(window.graphChart) window.graphChart.destroy();
            window.graphChart = new Chart(ctx, data);
        });
}
</script>
<!-- Graph Modal (always present) -->
<div id="graph-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:9999;">
    <div style="background:#fff;padding:2rem;border-radius:8px;max-width:90vw;max-height:90vh;overflow:auto;position:relative;">
        <button onclick="document.getElementById('graph-modal').style.display='none'" style="position:absolute;top:1rem;right:1rem;font-size:1.5rem;">&times;</button>
        <canvas id="graph-canvas" width="800" height="400"></canvas>
    </div>
</div>

</body>
</html>


