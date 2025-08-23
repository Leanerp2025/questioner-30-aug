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
$meeting_members = json_encode($_SESSION['assessment_data']['meeting_members'] ?? []);
$general_details = json_encode($_SESSION['assessment_data']['general_details'] ?? []);

$pdo->beginTransaction();
try {
    // Use temp_submission_id if it exists, otherwise insert new
    if (isset($_SESSION['temp_submission_id']) && $_SESSION['temp_submission_id']) {
        $submission_id = $_SESSION['temp_submission_id'];
        // Update submission info and mark as finalized
        $stmt = $pdo->prepare("UPDATE submissions SET organization_name=?, location=?, assessment_date=?, meeting_members=?, general_details=?, finalized=1 WHERE id=?");
        $stmt->execute([
            $organization_name,
            $location,
            $assessment_date,
            $meeting_members,
            $general_details,
            $submission_id
        ]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO submissions (organization_name, location, assessment_date, meeting_members, general_details, finalized) VALUES (?,?,?,?,?,1)"
        );
        $stmt->execute([
            $organization_name,
            $location,
            $assessment_date,
            $meeting_members,
            $general_details
        ]);
        $submission_id = $pdo->lastInsertId();
    }

    // No need to insert answers or descriptions here; they've been saved on each page.

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Content-Type: text/plain', true, 500);
    exit("An error occurred while saving the submission: " . htmlspecialchars($e->getMessage()));
}

// Clear session for next run
session_destroy();
header('Location: index.php?success=1');
exit;


