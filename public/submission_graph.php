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
    
    // Group ratings by section and fill number
    $section_fill_ratings = [];
    foreach ($ans as $a) {
        $section = $a['section_name'];
        $question_number = $a['question_number'];
        
        // Determine fill number based on question number pattern
        $fill_number = 1; // Default to first fill
        if (strpos($question_number, '_') !== false) {
            // Extract fill number from question number like "1_1" -> fill 2
            $parts = explode('_', $question_number);
            if (count($parts) >= 2) {
                $fill_number = intval($parts[1]) + 1;
            }
        }
        
        $section_key = $section . '_' . $fill_number;
        if (!isset($section_fill_ratings[$section_key])) {
            $section_fill_ratings[$section_key] = [];
        }
        $section_fill_ratings[$section_key][] = (int)$a['rating'];
    }
    
    // Group by fill number first, then by section
    $fill_groups = [];
    foreach ($section_fill_ratings as $section_key => $ratings) {
        $parts = explode('_', $section_key);
        $base_section = $parts[0];
        $fill_num = isset($parts[1]) ? intval($parts[1]) : 1;
        
        if (!isset($fill_groups[$fill_num])) {
            $fill_groups[$fill_num] = [];
        }
        $fill_groups[$fill_num][$base_section] = $ratings;
    }
    
    // Create separate graphs for each fill
    $fill_graphs = [];
    foreach ($fill_groups as $fill_num => $sections) {
        $labels = array_keys($sections);
        $data = [];
        
        // Get section descriptions for this fill
        $sectionDescriptions = [];
        try {
            $descStmt = $pdo->prepare("SELECT section_name, description FROM section_descriptions WHERE submission_id = ? AND fill_number = ?");
            $descStmt->execute([$id, $fill_num]);
            $descriptions = $descStmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($descriptions as $desc) {
                $sectionDescriptions[$desc['section_name']] = $desc['description'];
            }
        } catch (Exception $e) {
            error_log("Error fetching section descriptions: " . $e->getMessage());
        }
        
        // Create enhanced labels with descriptions
        $enhanced_labels = [];
        foreach ($labels as $section) {
            $ratings = $sections[$section];
            // Ignore N/A ratings (0/5) in average calculation
            $nonZeroRatings = array_values(array_filter($ratings, function ($r) {
                return (int)$r > 0;
            }));
            $avg = count($nonZeroRatings) ? array_sum($nonZeroRatings) / count($nonZeroRatings) : 0;
            $percentage = round(($avg / 5) * 100, 2);
            $data[] = $percentage;
            
            // Create label with description if available
            $description = isset($sectionDescriptions[$section]) ? trim($sectionDescriptions[$section]) : '';
            if (!empty($description)) {
                $enhanced_labels[] = $section . "\n_" . $description . "_";
            } else {
                $enhanced_labels[] = $section;
            }
        }
        
        $fill_label = $fill_num === 1 ? 'First Fill' : 'Fill ' . $fill_num;
        $fill_graphs[] = [
            "title" => "Section Ratings - " . $fill_label,
            "labels" => $enhanced_labels,
            "data" => $data
        ];
    }
    
    // Get individual question ratings grouped by section and fill
    $questionRatings = $pdo->prepare("SELECT section_name, question_number, rating FROM answers WHERE submission_id = ? AND rating IS NOT NULL ORDER BY 
        section_name,
        CASE 
            WHEN question_number REGEXP '^[0-9]+$' THEN CAST(question_number AS UNSIGNED)
            WHEN question_number REGEXP '^[0-9]+_[0-9]+$' THEN CAST(SUBSTRING_INDEX(question_number, '_', 1) AS UNSIGNED) * 1000 + CAST(SUBSTRING_INDEX(question_number, '_', -1) AS UNSIGNED)
            ELSE 999999
        END, question_number");
    $questionRatings->execute([$id]);
    $questionData = $questionRatings->fetchAll(PDO::FETCH_ASSOC);
    
    // Group questions by section and fill
    $question_groups = [];
    foreach ($questionData as $q) {
        $section = $q['section_name'];
        $question_number = $q['question_number'];
        
        // Determine fill number based on question number pattern
        $fill_number = 1; // Default to first fill
        if (strpos($question_number, '_') !== false) {
            // Extract fill number from question number like "1_1" -> fill 2
            $parts = explode('_', $question_number);
            if (count($parts) >= 2) {
                $fill_number = intval($parts[1]) + 1;
            }
        }
        
        $group_key = $section . '_' . $fill_number;
        if (!isset($question_groups[$group_key])) {
            $question_groups[$group_key] = [];
        }
        $question_groups[$group_key][] = [
            'question_number' => $question_number,
            'rating' => round(($q['rating'] / 5) * 100, 1)
        ];
    }
    
    // Create separate question graphs for each section and fill
    $question_graphs = [];
    foreach ($question_groups as $group_key => $questions) {
        $parts = explode('_', $group_key);
        $section = $parts[0];
        $fill_num = isset($parts[1]) ? intval($parts[1]) : 1;
        
        // Get section description for this fill
        $section_description = '';
        try {
            $descStmt = $pdo->prepare("SELECT description FROM section_descriptions WHERE submission_id = ? AND section_name = ? AND fill_number = ?");
            $descStmt->execute([$id, $section, $fill_num]);
            $desc = $descStmt->fetch(PDO::FETCH_ASSOC);
            if ($desc && !empty(trim($desc['description']))) {
                $section_description = trim($desc['description']);
            }
        } catch (Exception $e) {
            error_log("Error fetching section description for question graph: " . $e->getMessage());
        }
        
        $labels = [];
        $values = [];
        
        foreach ($questions as $q) {
            $labels[] = 'Q' . $q['question_number'];
            $values[] = $q['rating'];
        }
        
        $fill_label = $fill_num === 1 ? 'First Fill' : 'Fill ' . $fill_num;
        
        $question_graphs[] = [
            "title" => "Individual Question Ratings - " . $section . " (" . $fill_label . ")",
            "labels" => $labels,
            "values" => $values,
            "section_name" => $section,
            "section_description" => $section_description
        ];
    }
    
    $result = [
        "fill_graphs" => $fill_graphs,
        "question_graphs" => $question_graphs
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
