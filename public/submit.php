<?php
// Minimal submit handler for v2
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../lib/bootstrap.php';

if (!isset($_SESSION['assessment_data'])) {
	header('Location: index.php');
	exit;
}

$pdo = db();
ensure_schema();

$organization_name = $_SESSION['assessment_data']['organization_name'] ?? '';
$location = $_SESSION['assessment_data']['location'] ?? '';
$assessment_date = $_SESSION['assessment_data']['assessment_date'] ?? date('Y-m-d');
$name = $_SESSION['assessment_data']['name'] ?? '';
$designation = $_SESSION['assessment_data']['designation'] ?? '';

$pdo->beginTransaction();
try {
    // Use temp_submission_id if it exists, otherwise insert new
    if (isset($_SESSION['temp_submission_id']) && $_SESSION['temp_submission_id']) {
        $submission_id = $_SESSION['temp_submission_id'];
        // Update submission info and mark as finalized
        $stmt = $pdo->prepare("UPDATE submissions SET organization_name=?, location=?, assessment_date=?, name=?, designation=?, submitted_at=NOW(), finalized=1 WHERE id=?");
        $stmt->execute([
            $organization_name,
            $location,
            $assessment_date,
            $name,
            $designation,
            $submission_id
        ]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO submissions (organization_name, location, assessment_date, name, designation, submitted_at, finalized) VALUES (?,?,?,?,?,NOW(),1)"
        );
        $stmt->execute([
            $organization_name,
            $location,
            $assessment_date,
            $name,
            $designation
        ]);
        $submission_id = $pdo->lastInsertId();
    }

    // Update general details if they exist
    if (isset($_SESSION['assessment_data']['general_details']) && !empty($_SESSION['assessment_data']['general_details'])) {
        $gd = $_SESSION['assessment_data']['general_details'];
        
        // Check if general details already exist for this submission
        $checkStmt = $pdo->prepare("SELECT id FROM general_details WHERE submission_id = ?");
        $checkStmt->execute([$submission_id]);
        
        if ($checkStmt->rowCount() > 0) {
            // Update existing general details
            $updateGD = $pdo->prepare("UPDATE general_details SET company_name=?, annual_turnover=?, number_of_units=?, company_type=?, plant_capacity=?, total_manpower=?, operating_hours=?, number_of_dept=?, ot_policy=?, incentive_policy=?, vision=?, mission=?, major_customers=?, major_products=?, required_improvements=?, current_projects=?, expansion_plan=?, erp_usage=? WHERE submission_id=?");
            $updateGD->execute([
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
                $gd['erp_usage'],
                $submission_id
            ]);
        } else {
            // Insert new general details
            $insertGD = $pdo->prepare("INSERT INTO general_details (submission_id, company_name, annual_turnover, number_of_units, company_type, plant_capacity, total_manpower, operating_hours, number_of_dept, ot_policy, incentive_policy, vision, mission, major_customers, major_products, required_improvements, current_projects, expansion_plan, erp_usage) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $insertGD->execute([
                $submission_id,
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

    // No need to insert answers or descriptions here; they've been saved on each page.

    $pdo->commit();
    
    // Get the actual submission timestamp from database
    $timestampStmt = $pdo->prepare("SELECT submitted_at FROM submissions WHERE id = ?");
    $timestampStmt->execute([$submission_id]);
    $submissionData = $timestampStmt->fetch(PDO::FETCH_ASSOC);
    $submitted_at = $submissionData['submitted_at'] ?? date('Y-m-d H:i:s');
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Content-Type: text/plain', true, 500);
    exit("An error occurred while saving the submission: " . htmlspecialchars($e->getMessage()));
}

// Clear session for next run
session_destroy();

// Display success popup with submission ID
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Submitted Successfully</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .success-popup {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 90%;
            animation: slideIn 0.5s ease-out;
        }
        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: #4CAF50;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
            font-size: 28px;
        }
        .submission-id {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
            font-size: 18px;
            font-weight: bold;
            color: #495057;
        }
        .submission-id span {
            color: #007bff;
            font-size: 24px;
        }
        .message {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-secondary {
            background: #6c757d;
            margin-left: 15px;
        }
        .btn-secondary:hover {
            background: #545b62;
        }
        .submission-time {
            background: #e8f5e8;
            border: 2px solid #4CAF50;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            color: #2e7d32;
        }
    </style>
</head>
<body>
    <div class="success-popup">
        <div class="success-icon">✓</div>
        <h1>Assessment Submitted Successfully!</h1>
        <p class="message">
            Your Business Excellence Assessment has been completed and saved to our database. 
            You can now view, edit, or download your assessment using the submission ID below.
        </p>
        
        <div class="submission-id">
            Submission ID: <span><?php echo htmlspecialchars($submission_id); ?></span>
        </div>
        
        <div class="submission-time">
            <strong>Submitted:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($submitted_at)); ?>
        </div>
        
        <p class="message">
            <strong>Important:</strong> Please save this Submission ID for future reference. 
            You'll need it to access, edit, or download your assessment.
        </p>
        
        <div style="margin-top: 30px;">
            <a href="index.php" class="btn">Start New Assessment</a>
            <a href="all_assessments.php" class="btn btn-secondary" target="_blank">View All Assessments</a>
        </div>
    </div>
</body>
</html>
<?php
exit;


