<?php
require_once __DIR__ . '/../lib/bootstrap.php';
ensure_schema();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = db();
    $submissions = $pdo->query("SELECT * FROM submissions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$submissions) {
        echo '<div style="padding:1em;">No assessments found.</div>';
        exit;
    }
    
    echo '<div style="max-height:80vh;overflow:auto;">';
    echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" id="all_assessments_form">';
    echo '<input type="hidden" name="form_type" value="all_assessments_edit">';
    
    foreach ($submissions as $sub) {
        echo '<div style="border:1px solid #ccc;border-radius:8px;margin-bottom:2rem;padding:1.5rem;background:#f9f9f9;">';
        echo '<h4 style="margin-top:0;">Assessment ID: ' . htmlspecialchars($sub['id']) . ' | ' . htmlspecialchars($sub['organization_name']) . ' | ' . htmlspecialchars($sub['assessment_date']) . '</h4>';
        echo '<b>Location:</b> ' . htmlspecialchars($sub['location']) . '<br>';
        
        if (!empty($sub['submitted_at'])) {
            echo '<b>Submitted At:</b> ' . htmlspecialchars($sub['submitted_at']) . '<br>';
        } else {
            echo '<b>Status:</b> <span style="color: #ffc107; font-weight: bold;">In Progress</span><br>';
        }
        
        if (!empty($sub['name'])) {
            echo '<b>Member:</b> ' . htmlspecialchars($sub['name']);
            if (!empty($sub['designation'])) {
                echo ' <small>(' . htmlspecialchars($sub['designation']) . ')</small>';
            }
            echo '<br>';
        }
        
        // Get answers for this submission
        try {
            $answers = $pdo->prepare("SELECT id, submission_id, section_name, question_number, rating, remarks, image_path FROM answers WHERE submission_id = ? ORDER BY section_name, question_number+0, question_number");
            $answers->execute([$sub['id']]);
            $ans = $answers->fetchAll(PDO::FETCH_ASSOC);
            
            if ($ans) {
                $current_section = '';
                foreach ($ans as $a) {
                    if ($a['section_name'] !== $current_section) {
                        if ($current_section !== '') echo '</table>';
                        $current_section = $a['section_name'];
                        echo '<h5 style="margin:1em 0 0.5em 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px;">Section: ' . htmlspecialchars($current_section) . '</h5>';
                        
                        echo '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;background:#fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
                        echo '<tr style="background:linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);"><th style="padding: 12px; border: none;">Q#</th><th style="padding: 12px; border: none;">Rating</th><th style="padding: 12px; border: none;">Remarks</th><th style="padding: 12px; border: none;">Image</th></tr>';
                    }
                    
                    $aid = isset($a['id']) ? $a['id'] : '';
                    
                    if (empty($aid) || !is_numeric($aid)) {
                        continue;
                    }
                    
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($a['question_number']) . '</td>';
                    echo '<td><input type="number" name="answers[' . $aid . '][rating]" min="0" max="5" value="' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '') . '" style="width:4em;"></td>';
                    echo '<td><textarea name="answers[' . $aid . '][remarks]" rows="2" style="width:100%;">' . htmlspecialchars($a['remarks']) . '</textarea></td>';
                    
                    if ($a['image_path']) {
                        echo '<td><a href="../' . htmlspecialchars($a['image_path']) . '" target="_blank">View</a></td>';
                    } else {
                        echo '<td>-</td>';
                    }
                    echo '</tr>';
                }
                if ($current_section !== '') echo '</table>';
            } else {
                echo '<div style="margin:1em 0; padding:1em; background:#fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; color: #856404;">';
                echo '<strong>ℹ️ No answers found for this assessment.</strong> This assessment may not have been completed yet.';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div style="margin:1em 0; padding:1em; background:#f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
            echo '<strong>❌ Database Error:</strong> ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        
        // Action buttons
        echo '<div style="margin:1em 0;">'
            . '<a href="download_pdf.php?id=' . $sub['id'] . '" class="btn btn-primary" style="margin-right:0.5em;" target="_blank">📄 Download PDF</a> '
            . '<button type="button" class="btn btn-primary" onclick="event.preventDefault(); showGraph(' . $sub['id'] . ');">📊 View Graph</button>'
            . '</div>';
        echo '</div>';
    }
    
    // Save button
    echo '<div style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; background: white; padding: 15px 25px; border-radius: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); border: 2px solid #28a745;">';
    echo '<button type="submit" class="btn btn-success" style="font-size: 16px; font-weight: bold; padding: 12px 25px; border-radius: 20px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; color: white; box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);">💾 Save All Changes</button>';
    echo '</div>';
    
    echo '<div style="height: 100px;"></div>';
    echo '</form>';
    echo '</div>';
    
    // Add debugging script
    echo '<script>
    console.log("all_assessments.php loaded");
    console.log("showGraph function available:", typeof window.showGraph);
    console.log("Chart.js available:", typeof Chart);
    console.log("Graph modal element:", document.getElementById("graph-modal"));
    </script>';
    
} catch (Exception $e) {
    echo '<div style="color:red">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

