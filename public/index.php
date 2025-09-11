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

// if a new assessment is started, clear session
if (isset($_GET['new'])) {
    $user_id = $_SESSION['user_id'];
    $_SESSION = [];
    $_SESSION['user_id'] = $user_id;
    session_regenerate_id(true);
}

if (!isset($_SESSION['assessment_data'])) {
    $_SESSION['assessment_data'] = [];
}

// Handle messages from all_assessments form submission
$message = '';
$messageType = '';
$messageStyle = '';

if (isset($_GET['message']) && isset($_GET['message_type'])) {
    $message = urldecode($_GET['message']);
    $messageType = urldecode($_GET['message_type']);
    
    // Set message style based on type
    switch ($messageType) {
        case 'success':
            $messageStyle = 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
            break;
        case 'error':
            $messageStyle = 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;';
            break;
        case 'warning':
            $messageStyle = 'background: #fff3cd; color: #856404; border: 1px solid #ffeaa7;';
            break;
        case 'info':
            $messageStyle = 'background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb;';
            break;
        default:
            $messageStyle = 'background: #e2e3e5; color: #383d41; border: 1px solid #d6d8db;';
    }
    
    // Clear the message from URL to prevent it from reappearing on refresh
    echo '<script>
        // Remove message parameters from URL without refreshing the page
        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.searchParams.delete("message");
            url.searchParams.delete("message_type");
            window.history.replaceState({}, document.title, url);
        }
    </script>';
}

$errors = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if this is an edit form submission from all_assessments
    if (isset($_POST['form_type']) && $_POST['form_type'] === 'all_assessments_edit') {
        // This is an edit form submission, handle it in all_assessments.php
        // Redirect back to all_assessments.php to process the form
        header("Location: all_assessments.php");
        exit;
    }
    
    // --- Validation for new assessment creation ---
    if (empty($_POST['organization_name'])) {
        $errors[] = "Organization Name is required.";
    }
    if (empty($_POST['assessment_date'])) {
        $errors[] = "Assessment Date is required.";
    }
    // Validate member names - at least one member name is required
    $member_names = $_POST['member_names'] ?? [];
    $has_valid_member = false;
    foreach ($member_names as $name) {
        if (!empty(trim($name))) {
            $has_valid_member = true;
            break;
        }
    }
    if (!$has_valid_member) {
        $errors[] = "At least one Member Name is required.";
    }

    // --- Process if valid ---
    if (empty($errors)) {
        // Save to session only
        $_SESSION['assessment_data']['organization_name'] = $_POST['organization_name'] ?? '';
        $_SESSION['assessment_data']['assessment_date'] = $_POST['assessment_date'] ?? date('Y-m-d');
        $_SESSION['assessment_data']['location'] = $_POST['location'] ?? '';

        // Store multiple member information
        $member_names = $_POST['member_names'] ?? [];
        $member_designations = $_POST['member_designations'] ?? [];
        
        // Filter out empty names and create member data
        $members = [];
        for ($i = 0; $i < count($member_names); $i++) {
            if (!empty(trim($member_names[$i]))) {
                $members[] = [
                    'name' => trim($member_names[$i]),
                    'designation' => trim($member_designations[$i] ?? '')
                ];
            }
        }
        
        // Create comma-separated strings for all members
        $all_names = implode(', ', array_column($members, 'name'));
        $all_designations = implode(', ', array_column($members, 'designation'));

        // Store the comma-separated strings for DB insertion
        $_SESSION['assessment_data']['name'] = $all_names;
        $_SESSION['assessment_data']['designation'] = $all_designations;

        // Store all members as an array for multi-page logic
        $_SESSION['assessment_data']['members'] = $members;

        // Store general details
        $general_details = [
            'company_name' => $_POST['company_name'] ?? '',
            'annual_turnover' => $_POST['annual_turnover'] ?? '',
            'number_of_units' => $_POST['number_of_units'] ?? '',
            'company_type' => $_POST['company_type'] ?? '',
            'plant_capacity' => $_POST['plant_capacity'] ?? '',
            'total_manpower' => $_POST['total_manpower'] ?? '',
            'operating_hours' => $_POST['operating_hours'] ?? '',
            'number_of_dept' => $_POST['number_of_dept'] ?? '',
            'ot_policy' => $_POST['ot_policy'] ?? '',
            'incentive_policy' => $_POST['incentive_policy'] ?? '',
            'vision' => $_POST['vision'] ?? '',
            'mission' => $_POST['mission'] ?? '',
            'major_customers' => $_POST['major_customers'] ?? '',
            'major_products' => $_POST['major_products'] ?? '',
            'required_improvements' => $_POST['required_improvements'] ?? '',
            'current_projects' => $_POST['current_projects'] ?? '',
            'expansion_plan' => $_POST['expansion_plan'] ?? '',
            'erp_usage' => $_POST['erp_usage'] ?? ''
        ];
        $_SESSION['assessment_data']['general_details'] = $general_details;

        // Create a submission in the database if not already present
        ensure_schema();
        $pdo = db();
        if (!isset($_SESSION['temp_submission_id'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (organization_name, location, assessment_date, name, designation) VALUES (?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['assessment_data']['organization_name'],
                $_SESSION['assessment_data']['location'],
                $_SESSION['assessment_data']['assessment_date'],
                $_SESSION['assessment_data']['name'],
                $_SESSION['assessment_data']['designation']
            ]);
            $_SESSION['temp_submission_id'] = $pdo->lastInsertId();

            // Insert general details into separate table - only insert fields with actual content
            if (!empty($_SESSION['assessment_data']['general_details'])) {
                $gd = $_SESSION['assessment_data']['general_details'];
                
                // Check if any field has actual content (not just empty strings or null)
                $hasContent = false;
                $fields = ['company_name', 'annual_turnover', 'number_of_units', 'company_type', 'plant_capacity', 'total_manpower', 'operating_hours', 'number_of_dept', 'ot_policy', 'incentive_policy', 'vision', 'mission', 'major_customers', 'major_products', 'required_improvements', 'current_projects', 'expansion_plan', 'erp_usage'];
                
                foreach ($fields as $field) {
                    if (isset($gd[$field]) && trim($gd[$field]) !== '') {
                        $hasContent = true;
                        break;
                    }
                }
                
                // Only proceed if there's actual content
                if ($hasContent) {
                    // Build dynamic INSERT query with only fields that have content
                    $insertFields = ['submission_id'];
                    $insertValues = [$_SESSION['temp_submission_id']];
                    $placeholders = ['?'];
                    
                    foreach ($fields as $field) {
                        if (isset($gd[$field]) && trim($gd[$field]) !== '') {
                            $insertFields[] = $field;
                            $insertValues[] = trim($gd[$field]);
                            $placeholders[] = '?';
                        }
                    }
                    
                    if (count($insertFields) > 1) { // More than just submission_id
                        $stmtGD = $pdo->prepare("INSERT INTO general_details (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")");
                        $stmtGD->execute($insertValues);
                    }
                }
            }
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
        
        		.btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            color: white;
        }
        
        .btn-info {
            background-color: #17a2b8;
            border-color: #17a2b8;
            color: white;
        }
        
        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        .member-entry {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        
        .member-entry:hover {
            border-color: #007bff;
            background-color: #f0f8ff;
        }
        
        .remove-member-btn {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background-color: #dc3545;
            color: white;
            border: 2px solid white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            transition: all 0.2s ease;
            z-index: 10;
        }
        
        .remove-member-btn:hover {
            background-color: #c82333;
            transform: scale(1.1);
            box-shadow: 0 3px 6px rgba(0,0,0,0.3);
        }
        
        .remove-member-btn:active {
            transform: scale(0.95);
        }
        
        /* Graph modal improvements */
        #graph-modal > div {
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        #section-charts-container,
        #question-charts-container {
            width: 100%;
            max-width: 100%;
        }
        
        #section-charts-container > div,
        #question-charts-container > div {
            width: 100%;
            margin-bottom: 2rem;
        }
        
        #section-charts-container canvas,
        #question-charts-container canvas {
            width: 100% !important;
            max-width: 100% !important;
        }
	</style>
</head>
<body>

<div class="container">
	<header class="header" style="padding-top: 0.5rem; padding-bottom: 0.5rem;">
	<div class="title">
            <div class="left-side" style="width: 100%; justify-content: space-between; align-items: center;">
                <img src="logo/lean on us without BG.png" alt="Lean On Us Logo" style="height: 70px; width: 160px; object-fit: contain; border-radius: 4px;">
			    <div style="text-align: center;">
				    <h2>Business Excellence Assessment</h2>
				    <p>Page 1 of 8 • Assessment details</p>
			    </div>
                <img src="logo/leanerp without BG.png" alt="LeanERP Logo" style="height: 70px; width: 160px; object-fit: contain; border-radius: 4px;">
		</div>
	</div>
    <div style="text-align: right; padding: 10px;">
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
	<div class="progress"><div class="bar" style="width:12.5%"></div></div>
	</header>

	<main class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1 class="main-title">Assessment Details</h1>
        </div>
        
        <!-- Display success message after saving changes in All Previous Assessments -->
        <?php
        if (isset($_GET['saved']) && $_GET['saved'] === '1') {
            echo '<div style="padding: 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: 0.375rem; color: #0f5132; background-color: #d1e7dd; border-color: #badbcc; text-align: center; font-weight: bold;">';
            echo '🎉 All changes have been saved successfully!';
            echo '</div>';
        }
        ?>

		<form action="index.php" method="post">
			<style>
				.form-control {
					max-width: 480px;
				}
			</style>

			<?php if (!empty($message)): ?>
			<div id="message-display" style="padding: 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: 0.375rem; <?php echo $messageStyle; ?> box-shadow: 0 4px 20px rgba(0,0,0,0.3); position: relative;">
				<button onclick="this.parentElement.style.display='none'" style="position: absolute; top: 0.5rem; right: 0.5rem; background: none; border: none; font-size: 1.2rem; cursor: pointer; color: inherit;">&times;</button>
				<?php 
				$icon = '';
				switch ($messageType) {
					case 'success': $icon = '✅ '; break;
					case 'error': $icon = '❌ '; break;
					case 'warning': $icon = '⚠️ '; break;
					case 'info': $icon = 'ℹ️ '; break;
					default: $icon = '💬 ';
				}
				echo $icon . htmlspecialchars($message); 
				?>
			</div>
			<?php endif; ?>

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

			<h3>Member Information</h3>
			<div id="members-container">
				<div class="member-entry" data-member-id="1">
					<div style="position: relative;">
						<button type="button" class="remove-member-btn" style="display: none;" onclick="removeMember(this)" title="Remove member">
							×
						</button>
						<div class="form-group">
							<label class="form-label">Name <span style="color: #dc3545;">*</span></label>
							<input class="form-control" name="member_names[]" placeholder="Full Name" required>
						</div>
						<div class="form-group">
							<label class="form-label">Designation</label>
							<input class="form-control" name="member_designations[]" placeholder="e.g. CEO, Plant Head">
						</div>
					</div>
				</div>
			</div>
			<div style="margin-bottom: 20px;">
				<button type="button" class="btn btn-secondary" onclick="addMember()" style="padding: 10px 20px;">
					➕ Add Another Member
				</button>
			</div>

			<hr style="margin: 2rem 0; border: 0; border-top: 1px solid var(--border-color);">

			<h3>GENERAL DETAILS</h3>
			<div class="form-group">
				<label class="form-label">Company Name</label>
				<textarea class="form-control" name="company_name" rows="2" placeholder="Enter company name"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Annual Turnover</label>
				<textarea class="form-control" name="annual_turnover" rows="2" placeholder="Enter annual turnover"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Number of Units</label>
				<textarea class="form-control" name="number_of_units" rows="2" placeholder="Enter number of units"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Company Type</label>
				<textarea class="form-control" name="company_type" rows="2" placeholder="Enter company type"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Plant Capacity</label>
				<textarea class="form-control" name="plant_capacity" rows="2" placeholder="Enter plant capacity"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Total Manpower</label>
				<textarea class="form-control" name="total_manpower" rows="2" placeholder="Enter total manpower"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Operating Hours</label>
				<textarea class="form-control" name="operating_hours" rows="2" placeholder="Enter operating hours"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Number of Departments</label>
				<textarea class="form-control" name="number_of_dept" rows="2" placeholder="Enter number of departments"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">O.T Policy</label>
				<textarea class="form-control" name="ot_policy" rows="2" placeholder="Enter O.T policy"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Incentive Policy</label>
				<textarea class="form-control" name="incentive_policy" rows="2" placeholder="Enter incentive policy"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Vision</label>
				<textarea class="form-control" name="vision" rows="2" placeholder="Enter company vision"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Mission</label>
				<textarea class="form-control" name="mission" rows="2" placeholder="Enter company mission"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Major Customers</label>
				<textarea class="form-control" name="major_customers" rows="2" placeholder="Enter major customers"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Major Products</label>
				<textarea class="form-control" name="major_products" rows="2" placeholder="Enter major products"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Required Area of Improvements</label>
				<textarea class="form-control" name="required_improvements" rows="2" placeholder="Enter required areas of improvement"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Current Projects Undertaken</label>
				<textarea class="form-control" name="current_projects" rows="2" placeholder="Enter current projects undertaken"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Plan for Expansion</label>
				<textarea class="form-control" name="expansion_plan" rows="2" placeholder="Enter expansion plans"></textarea>
			</div>
			<div class="form-group">
				<label class="form-label">Usage of ERP</label>
				<textarea class="form-control" name="erp_usage" rows="2" placeholder="Enter ERP usage details"></textarea>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
<script>
// Auto-hide success/error messages after 5 seconds
setTimeout(function() {
    const messageDisplay = document.getElementById("message-display");
    if (messageDisplay) {
        messageDisplay.style.display = "none";
    }
}, 5000);

function showAllAssessments() {
    document.getElementById('all-assessments-modal').style.display = 'flex';
    fetch('all_assessments.php')
        .then(r => r.text())
        .then(html => {
            document.getElementById('all-assessments-content').innerHTML = html;
        });
}

// Global showGraph function that will be available for all_assessments.php
window.showGraph = function(id) {
    console.log("showGraph called with ID:", id);
    
    // Show modal and reset state
    const modal = document.getElementById("graph-modal");
    const sectionContainer = document.getElementById("section-charts-container");
    const sectionLoading = document.getElementById("graph-loading");
    const sectionError = document.getElementById("graph-error");
    const questionContainer = document.getElementById("question-charts-container");
    const questionLoading = document.getElementById("question-ratings-loading");
    const questionError = document.getElementById("question-ratings-error");
    
    if (!modal || !sectionContainer || !sectionLoading || !sectionError || !questionContainer || !questionLoading || !questionError) {
        console.error("Required graph elements not found:", { modal, sectionContainer, sectionLoading, sectionError, questionContainer, questionLoading, questionError });
        alert("Graph modal elements not found. Please refresh the page.");
        return;
    }
    
    modal.style.display = "flex";
    
    // Reset all states
    sectionLoading.style.display = "block";
    sectionError.style.display = "none";
    questionLoading.style.display = "block";
    questionError.style.display = "none";
    
    console.log("Chart.js version:", Chart.version);
    
    // Register custom plugin for always-visible values
    Chart.register({
        id: 'alwaysVisibleValues',
        afterDraw: function(chart) {
            if (chart.drawValues) {
                chart.drawValues();
            }
        }
    });
    
    // Fetch graph data
    console.log("Fetching from: submission_graph.php?id=" + id);
    
    fetch("submission_graph.php?id=" + id)
        .then(response => {
            console.log("Response status:", response.status);
            if (!response.ok) {
                throw new Error("Network response was not ok: " + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log("Graph data received:", data);
            
            // Create section ratings charts
            if (data && data.fill_graphs && Array.isArray(data.fill_graphs)) {
                createSectionCharts(data.fill_graphs);
            } else {
                throw new Error("Invalid section ratings data structure received");
            }
            
            // Create question ratings charts
            if (data && data.question_graphs && Array.isArray(data.question_graphs)) {
                createQuestionCharts(data.question_graphs);
            } else {
                questionError.style.display = "block";
                questionError.innerHTML = "No question ratings data available for this assessment.";
            }
        })
        .catch(error => {
            console.error("Error loading graph:", error);
            sectionError.style.display = "block";
            sectionError.innerHTML = "Error loading section ratings: " + error.message;
            questionError.style.display = "block";
            questionError.innerHTML = "Error loading question ratings: " + error.message;
        });
}

// Function to create section ratings charts
function createSectionCharts(fillGraphs) {
    const loading = document.getElementById("graph-loading");
    const container = document.getElementById("section-charts-container");
    const error = document.getElementById("graph-error");
    
    loading.style.display = "none";
    
    // Clear existing charts
    container.innerHTML = '';
    
    // Destroy existing charts
    if (window.sectionCharts) {
        window.sectionCharts.forEach(chart => {
            if (chart) chart.destroy();
        });
    }
    window.sectionCharts = [];
    
    console.log("Creating section charts with data:", fillGraphs);
    
    fillGraphs.forEach((fillData, index) => {
        // Create chart container
        const chartDiv = document.createElement('div');
        chartDiv.style.marginBottom = '2rem';
        chartDiv.innerHTML = `
            <h4 style="color:#555;margin-bottom:1rem;">${fillData.title} (Out of 100)</h4>
            <div style="position:relative;height:400px;max-width:100%;">
                <canvas id="section-chart-${index}" style="max-width:100%;height:100% !important;"></canvas>
            </div>
        `;
        container.appendChild(chartDiv);
        
        // Create chart
        const canvas = document.getElementById(`section-chart-${index}`);
        const ctx = canvas.getContext("2d");
        
        const chart = new Chart(ctx, {
            type: "bar",
            data: {
                labels: fillData.labels,
                datasets: [{
                    label: "Average Rating (%)",
                    data: fillData.data,
                    backgroundColor: "#0d6efd",
                    borderColor: "#0d6efd",
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: false
                    },
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + '%';
                            }
                        }
                    },
                    alwaysVisibleValues: true
                },
                animation: {
                    onComplete: function() {
                        setTimeout(() => {
                            const ctx = this.chart.ctx;
                            ctx.font = 'bold 12px Arial';
                            ctx.fillStyle = '#333';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            
                            this.data.datasets.forEach((dataset, i) => {
                                const meta = this.getDatasetMeta(i);
                                meta.data.forEach((bar, index) => {
                                    const data = dataset.data[index];
                                    if (data > 0) {
                                        ctx.fillText(Math.round(data), bar.x, bar.y - 5);
                                    }
                                });
                            });
                        }, 100);
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 110,
                        title: {
                            display: true,
                            text: "Rating (Out of 100)"
                        },
                        ticks: {
                            callback: function(value) {
                                return value === 110 ? null : value;
                            }
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: "Section"
                        },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 0,
                            padding: 10
                        }
                    }
                }
            }
        });
        
        // Add custom method to draw values
        chart.drawValues = function() {
            const ctx = this.ctx;
            ctx.font = 'bold 12px Arial';
            ctx.fillStyle = '#333';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            
            this.data.datasets.forEach((dataset, i) => {
                const meta = this.getDatasetMeta(i);
                meta.data.forEach((bar, index) => {
                    const data = dataset.data[index];
                    if (data > 0) {
                        ctx.fillText(Math.round(data), bar.x, bar.y - 5);
                    }
                });
            });
        };
        
        // Draw values immediately and on resize
        setTimeout(() => chart.drawValues(), 200);
        chart.resize = function() {
            Chart.prototype.resize.call(this);
            setTimeout(() => this.drawValues(), 100);
        };
        
        window.sectionCharts.push(chart);
    });
    
    console.log("Section charts created successfully");
}

// Function to create question ratings charts
function createQuestionCharts(questionGraphs) {
    const loading = document.getElementById("question-ratings-loading");
    const container = document.getElementById("question-charts-container");
    const error = document.getElementById("question-ratings-error");
    
    loading.style.display = "none";
    
    // Clear existing charts
    container.innerHTML = '';
    
    // Destroy existing charts
    if (window.questionCharts) {
        window.questionCharts.forEach(chart => {
            if (chart) chart.destroy();
        });
    }
    window.questionCharts = [];
    
    console.log("Creating question charts with data:", questionGraphs);
    
    questionGraphs.forEach((questionData, index) => {
        // Create chart container
        const chartDiv = document.createElement('div');
        chartDiv.style.marginBottom = '2rem';
        const descriptionText = questionData.section_description ? `<div style="text-align:center;margin-top:10px;font-style:italic;color:#666;font-weight:500;">${questionData.section_name} - _${questionData.section_description}_</div>` : '';
        chartDiv.innerHTML = `
            <h4 style="color:#555;margin-bottom:1rem;">${questionData.title} (Out of 100)</h4>
            <div style="position:relative;height:400px;max-width:100%;">
                <canvas id="question-chart-${index}" style="max-width:100%;height:100% !important;"></canvas>
            </div>
            ${descriptionText}
        `;
        container.appendChild(chartDiv);
        
        // Create chart
        const canvas = document.getElementById(`question-chart-${index}`);
        const ctx = canvas.getContext("2d");
        
        const chart = new Chart(ctx, {
            type: "bar",
            data: {
                labels: questionData.labels,
                datasets: [{
                    label: "Rating (Out of 100)",
                    data: questionData.values,
                    backgroundColor: "rgba(75, 192, 192, 0.8)",
                    borderColor: "rgba(75, 192, 192, 1)",
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: false
                    },
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + '%';
                            }
                        }
                    },
                    alwaysVisibleValues: true
                },
                animation: {
                    onComplete: function() {
                        setTimeout(() => {
                            const ctx = this.chart.ctx;
                            ctx.font = 'bold 12px Arial';
                            ctx.fillStyle = '#333';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            
                            this.data.datasets.forEach((dataset, i) => {
                                const meta = this.getDatasetMeta(i);
                                meta.data.forEach((bar, index) => {
                                    const data = dataset.data[index];
                                    if (data > 0) {
                                        ctx.fillText(Math.round(data), bar.x, bar.y - 5);
                                    }
                                });
                            });
                        }, 100);
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 110,
                        title: {
                            display: true,
                            text: "Rating (Out of 100)"
                        },
                        ticks: {
                            callback: function(value) {
                                return value === 110 ? null : value;
                            }
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: "Question Number"
                        }
                    }
                }
            }
        });
        
        // Add custom method to draw values
        chart.drawValues = function() {
            const ctx = this.ctx;
            ctx.font = 'bold 12px Arial';
            ctx.fillStyle = '#333';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            
            this.data.datasets.forEach((dataset, i) => {
                const meta = this.getDatasetMeta(i);
                meta.data.forEach((bar, index) => {
                    const data = dataset.data[index];
                    if (data > 0) {
                        ctx.fillText(Math.round(data), bar.x, bar.y - 5);
                    }
                });
            });
        };
        
        // Draw values immediately and on resize
        setTimeout(() => chart.drawValues(), 200);
        chart.resize = function() {
            Chart.prototype.resize.call(this);
            setTimeout(() => this.drawValues(), 100);
        };
        
        window.questionCharts.push(chart);
    });
    
    console.log("Question charts created successfully");
}

// Member management functions
let memberCounter = 1;

function addMember() {
    memberCounter++;
    const container = document.getElementById('members-container');
    const newMember = document.createElement('div');
    newMember.className = 'member-entry';
    newMember.setAttribute('data-member-id', memberCounter);
    
    newMember.innerHTML = `
        <div style="position: relative;">
            <button type="button" class="remove-member-btn" onclick="removeMember(this)" title="Remove member">
                ×
            </button>
            <div class="form-group">
                <label class="form-label">Name <span style="color: #dc3545;">*</span></label>
                <input class="form-control" name="member_names[]" placeholder="Full Name" required>
            </div>
            <div class="form-group">
                <label class="form-label">Designation</label>
                <input class="form-control" name="member_designations[]" placeholder="e.g. CEO, Plant Head">
            </div>
        </div>
    `;
    
    container.appendChild(newMember);
    
    // Show remove buttons for all entries if there's more than one
    updateRemoveButtons();
}

function removeMember(button) {
    const memberEntry = button.closest('.member-entry');
    memberEntry.remove();
    
    // Update remove buttons visibility
    updateRemoveButtons();
}

function updateRemoveButtons() {
    const memberEntries = document.querySelectorAll('.member-entry');
    const removeButtons = document.querySelectorAll('.remove-member-btn');
    
    // Show remove buttons only if there's more than one member
    removeButtons.forEach(button => {
        button.style.display = memberEntries.length > 1 ? 'block' : 'none';
    });
}

// Initialize remove buttons on page load
document.addEventListener('DOMContentLoaded', function() {
    updateRemoveButtons();
});

</script>

<!-- Graph Modal (always present) -->
<div id="graph-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:9999;">
    <div style="background:#fff;padding:2rem;border-radius:8px;width:98vw;height:95vh;overflow-y:auto;overflow-x:hidden;position:relative;">
        <button onclick="document.getElementById('graph-modal').style.display='none'" style="position:sticky;top:1rem;float:right;z-index:100;right:1rem;font-size:1.5rem;background:none;border:none;cursor:pointer;">&times;</button>
        <h3 style="margin-top:0;color:#333;">Assessment Analysis</h3>
        
                                      <!-- Section Ratings Charts -->
               <div id="section-charts-container">
                   <div id="graph-loading" style="text-align:center;padding:1rem;color:#666;">
                       <div>Loading section ratings...</div>
                   </div>
                   <div id="graph-error" style="display:none;text-align:center;padding:1rem;color:#c62828;background:#ffebee;border-radius:8px;"></div>
               </div>
        
                 <!-- Question Ratings Charts -->
         <div id="question-charts-container">
             <div id="question-ratings-loading" style="text-align:center;padding:1rem;color:#666;">
                 <div>Loading question ratings...</div>
             </div>
             <div id="question-ratings-error" style="display:none;text-align:center;padding:1rem;color:#c62828;background:#ffebee;border-radius:8px;"></div>
         </div>
    </div>
</div>

<!-- Copyright -->
<div style="text-align: center; padding: 20px; margin-top: 30px; border-top: 1px solid #e0e0e0; color: #666; font-size: 14px;">
    Copyright © Version 1.0 September 2025 Lean On Us Business Excellence
</div>

</body>
</html>
