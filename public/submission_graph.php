<?php
require_once __DIR__ . '/../lib/bootstrap.php';
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Log the request for debugging
error_log("Graph request for submission ID: " . $id);

if (!$id) {
    error_log("No valid ID provided");
    die(json_encode([
        "type" => "bar",
        "data" => ["labels" => [], "datasets" => []],
        "options" => ["plugins" => ["title" => ["display" => true, "text" => "No Submission ID"]]]
    ]));
}

try {
    $pdo = db();
    
    // Check if answers table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'answers'");
    if ($tableCheck->rowCount() == 0) {
        error_log("Answers table does not exist");
        die(json_encode([
            "type" => "bar",
            "data" => ["labels" => [], "datasets" => []],
            "options" => ["plugins" => ["title" => ["display" => true, "text" => "Database Error: Answers table missing"]]]
        ]));
    }
    
    $answers = $pdo->prepare("SELECT section_name, question_number, rating FROM answers WHERE submission_id = ? AND rating IS NOT NULL");
    $answers->execute([$id]);
    $ans = $answers->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("Found " . count($ans) . " answers with ratings for submission " . $id);
    
    if (!$ans) {
        echo json_encode([
            "type" => "bar",
            "data" => ["labels" => [], "datasets" => []],
            "options" => ["plugins" => ["title" => ["display" => true, "text" => "No Ratings Found"]]]
        ]);
        exit;
    }
    
    $section_ratings = [];
    foreach ($ans as $a) {
        $section = $a['section_name'];
        if (!isset($section_ratings[$section])) $section_ratings[$section] = [];
        $section_ratings[$section][] = (int)$a['rating'];
    }
    
    $labels = array_keys($section_ratings);
    $data = [];
    foreach ($labels as $section) {
        $ratings = $section_ratings[$section];
        $avg = count($ratings) ? array_sum($ratings)/count($ratings) : 0;
        // Convert 1-5 scale to percentage (out of 100)
        $percentage = round(($avg / 5) * 100, 2);
        $data[] = $percentage;
    }
    
    // Get individual question ratings for this submission
    $questionRatings = $pdo->prepare("SELECT question_number, rating FROM answers WHERE submission_id = ? AND rating IS NOT NULL ORDER BY 
        CASE 
            WHEN question_number REGEXP '^[0-9]+$' THEN CAST(question_number AS UNSIGNED)
            WHEN question_number REGEXP '^[0-9]+_[0-9]+$' THEN CAST(SUBSTRING_INDEX(question_number, '_', 1) AS UNSIGNED) * 1000 + CAST(SUBSTRING_INDEX(question_number, '_', -1) AS UNSIGNED)
            ELSE 999999
        END, question_number");
    $questionRatings->execute([$id]);
    $questionData = $questionRatings->fetchAll(PDO::FETCH_ASSOC);
    
    $questionLabels = [];
    $questionValues = [];
    foreach ($questionData as $q) {
        $questionLabels[] = 'Q' . $q['question_number'];
        // Convert 0-5 rating to 0-100 scale
        $questionValues[] = round(($q['rating'] / 5) * 100, 1);
    }
    
    $result = [
        "type" => "bar",
        "data" => [
            "labels" => $labels,
            "datasets" => [[
                "label" => "Average Rating (%)",
                "data" => $data,
                "backgroundColor" => "#0d6efd"
            ]]
        ],
        "options" => [
            "responsive" => true,
            "plugins" => [
                "title" => ["display" => true, "text" => "Average Ratings by Section (%)"],
                "legend" => ["display" => false]
            ],
            "scales" => [
                "y" => ["beginAtZero" => true, "max" => 100]
            ]
        ]
    ];
    
    // Add question ratings data to the response
    $result["question_ratings"] = [
        "labels" => $questionLabels,
        "values" => $questionValues
    ];
    
    error_log("Graph data generated: " . json_encode($result));
    echo json_encode($result);
    
} catch (Exception $e) {
    error_log("Error generating graph: " . $e->getMessage());
    echo json_encode([
        "type" => "bar",
        "data" => ["labels" => [], "datasets" => []],
        "options" => ["plugins" => ["title" => ["display" => true, "text" => "Error: " . $e->getMessage()]]]
    ]);
}
