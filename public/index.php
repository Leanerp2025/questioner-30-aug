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
    if (empty($_POST['member_name'])) {
        $errors[] = "Member Name is required.";
    }

    // --- Process if valid ---
    if (empty($errors)) {
        // Save to session only
        $_SESSION['assessment_data']['organization_name'] = $_POST['organization_name'] ?? '';
        $_SESSION['assessment_data']['assessment_date'] = $_POST['assessment_date'] ?? date('Y-m-d');
        $_SESSION['assessment_data']['location'] = $_POST['location'] ?? '';

        // Store single member information
        $_SESSION['assessment_data']['name'] = $_POST['member_name'] ?? '';
        $_SESSION['assessment_data']['designation'] = $_POST['member_designation'] ?? '';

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

            // Insert general details into separate table
            if (!empty($_SESSION['assessment_data']['general_details'])) {
                $gd = $_SESSION['assessment_data']['general_details'];
                $stmtGD = $pdo->prepare("INSERT INTO general_details (submission_id, company_name, annual_turnover, number_of_units, company_type, plant_capacity, total_manpower, operating_hours, number_of_dept, ot_policy, incentive_policy, vision, mission, major_customers, major_products, required_improvements, current_projects, expansion_plan, erp_usage) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmtGD->execute([
                    $_SESSION['temp_submission_id'],
                    $gd['company_name'],
                    $gd['annual_turnover'],
                    $gd['number_of_units'],
                    $gd['company_type'],
                    $gd['plant_capacity'],
                    $gd['total_manpower'],
                    $gd['operating_hours'],
                    $gd['number_of_dept'],
                    $gd['ot_policy'],
                    $gd['incentive_policy'],
                    $gd['vision'],
                    $gd['mission'],
                    $gd['major_customers'],
                    $gd['major_products'],
                    $gd['required_improvements'],
                    $gd['current_projects'],
                    $gd['expansion_plan'],
                    $gd['erp_usage']
                ]);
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
			<div class="form-group">
				<label class="form-label">Name <span style="color: #dc3545;">*</span></label>
				<input class="form-control" name="member_name" placeholder="Full Name" required>
			</div>
			<div class="form-group">
				<label class="form-label">Designation</label>
				<input class="form-control" name="member_designation" placeholder="e.g. CEO, Plant Head">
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
    const loading = document.getElementById("graph-loading");
    const canvas = document.getElementById("graph-canvas");
    const error = document.getElementById("graph-error");
    
    if (!modal || !loading || !canvas || !error) {
        console.error("Required graph elements not found:", { modal, loading, canvas, error });
        alert("Graph modal elements not found. Please refresh the page.");
        return;
    }
    
    modal.style.display = "flex";
    loading.style.display = "block";
    canvas.style.display = "none";
    error.style.display = "none";
    
    console.log("Chart.js version:", Chart.version);
    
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
            
            if (!data || !data.data || !data.data.labels || !data.data.datasets) {
                throw new Error("Invalid graph data structure received");
            }
            
            loading.style.display = "none";
            canvas.style.display = "block";
            
            if (window.graphChart) {
                console.log("Destroying existing chart");
                window.graphChart.destroy();
            }
            
            const ctx = canvas.getContext("2d");
            console.log("Creating new chart with data:", data);
            window.graphChart = new Chart(ctx, data);
            
            console.log("Chart created successfully");
        })
        .catch(error => {
            console.error("Error loading graph:", error);
            loading.style.display = "none";
            error.style.display = "block";
            error.innerHTML = "Error loading graph data: " + error.message;
        });
}
</script>

<!-- Graph Modal (always present) -->
<div id="graph-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:9999;">
    <div style="background:#fff;padding:2rem;border-radius:8px;max-width:90vw;max-height:90vh;overflow:auto;position:relative;">
        <button onclick="document.getElementById('graph-modal').style.display='none'" style="position:absolute;top:1rem;right:1rem;font-size:1.5rem;background:none;border:none;cursor:pointer;">&times;</button>
        <h3 style="margin-top:0;color:#333;">Assessment Graph</h3>
        <div id="graph-loading" style="text-align:center;padding:2rem;color:#666;">
            <div>Loading graph data...</div>
        </div>
        <canvas id="graph-canvas" width="800" height="400" style="display:none;"></canvas>
        <div id="graph-error" style="display:none;text-align:center;padding:2rem;color:#c62828;background:#ffebee;border-radius:8px;margin-top:1rem;"></div>
    </div>
</div>

</body>
</html>
