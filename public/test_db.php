<?php
require_once __DIR__ . '/../lib/bootstrap.php';

echo "<h2>Database Connection Test</h2>";

try {
    $pdo = db();
    echo "<p style='color:green'>✅ Database connection successful</p>";
    
    // Check if answers table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'answers'");
    if ($tableCheck->rowCount() > 0) {
        echo "<p style='color:green'>✅ Answers table exists</p>";
        
        // Check table structure
        $columns = $pdo->query("DESCRIBE answers")->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Answers table structure:</h3>";
        echo "<table border='1' style='border-collapse:collapse; margin:10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Default']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check for submissions
        $submissions = $pdo->query("SELECT COUNT(*) as count FROM submissions")->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total submissions: " . $submissions['count'] . "</p>";
        
        // Check for answers with ratings
        $answers = $pdo->query("SELECT COUNT(*) as count FROM answers WHERE rating IS NOT NULL")->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total answers with ratings: " . $answers['count'] . "</p>";
        
        // Show sample data
        if ($answers['count'] > 0) {
            echo "<h3>Sample answers with ratings:</h3>";
            $sample = $pdo->query("SELECT submission_id, section_name, question_number, rating FROM answers WHERE rating IS NOT NULL LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
            echo "<table border='1' style='border-collapse:collapse; margin:10px 0;'>";
            echo "<tr><th>Submission ID</th><th>Section</th><th>Question</th><th>Rating</th></tr>";
            foreach ($sample as $row) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['submission_id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['section_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['question_number']) . "</td>";
                echo "<td>" . htmlspecialchars($row['rating']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color:red'>❌ Answers table does not exist</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='index.php'>Back to Index</a></p>";
?>

