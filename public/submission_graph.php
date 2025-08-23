<?php
require_once __DIR__ . '/../lib/bootstrap.php';
header('Content-Type: application/json');
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) die(json_encode(["type"=>"bar","data"=>["labels"=>[],"datasets"=>[]]]));
$pdo = db();
$answers = $pdo->prepare("SELECT section_name, question_number, rating FROM answers WHERE submission_id = ? AND rating IS NOT NULL");
$answers->execute([$id]);
$ans = $answers->fetchAll(PDO::FETCH_ASSOC);
if (!$ans) {
    echo json_encode([
        "type" => "bar",
        "data" => ["labels" => [], "datasets" => []],
        "options" => ["plugins" => ["title" => ["display" => true, "text" => "No Ratings"]]]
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
    $data[] = round($avg,2);
}
echo json_encode([
    "type" => "bar",
    "data" => [
        "labels" => $labels,
        "datasets" => [[
            "label" => "Average Rating",
            "data" => $data,
            "backgroundColor" => "#0d6efd"
        ]]
    ],
    "options" => [
        "responsive" => true,
        "plugins" => [
            "title" => ["display" => true, "text" => "Average Ratings by Section"],
            "legend" => ["display" => false]
        ],
        "scales" => [
            "y" => ["beginAtZero" => true, "max" => 5]
        ]
    ]
]);
