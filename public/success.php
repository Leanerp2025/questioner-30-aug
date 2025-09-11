<?php
require_once __DIR__ . '/../lib/bootstrap.php';

// Check if the user is logged in
if (!is_logged_in()) {
    header('Location: login.php');
    exit();
}

$id = $_GET['submission_id'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<title>Submitted</title>
	<style>
		body{font-family:Segoe UI,Arial,sans-serif;background:#f7f8fa;padding:30px}
		.box{max-width:700px;margin:0 auto;background:#ecfdf5;border:1px solid #34d399;border-radius:12px;padding:24px}
		a.btn{display:inline-block;padding:10px 16px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none}
	</style>
</head>
<body>
<div class="box">
	<h2>✅ Submission successful</h2>
	<p>Your submission ID: <strong>#<?= htmlspecialchars($id) ?></strong></p>
	<p>
		<a class="btn" href="index.php">Start another</a>
	</p>
</div>
</body>
</html>


