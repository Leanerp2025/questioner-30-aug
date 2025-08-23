<?php
require_once __DIR__ . '/../lib/bootstrap.php';
ensure_schema();
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = db();
    $submissions = $pdo->query("SELECT * FROM submissions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    if (!$submissions) {
        echo '<div style="padding:1em;">No assessments found.</div>';
        exit;
    }
    // Add POST handling to update answers
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answers'])) {
        $pdo = db();
        ensure_schema();
        $update = $pdo->prepare("UPDATE answers SET rating = ?, remarks = ?, description = ? WHERE id = ?");
        foreach ($_POST['answers'] as $id => $data) {
            $rating = $data['rating'] === '' ? null : (int)$data['rating'];
            $remarks = $data['remarks'];
            $description = $data['description'];
            $update->execute([$rating, $remarks, $description, $id]);
        }
        echo '<div style="padding:1em;color:green;font-weight:bold;">Changes saved successfully!</div>';
    }
    echo '<div style="max-height:80vh;overflow:auto;">';
    // Wrap all content in form
    echo '<form method="post">';
    foreach ($submissions as $sub) {
        echo '<div style="border:1px solid #ccc;border-radius:8px;margin-bottom:2rem;padding:1.5rem;background:#f9f9f9;">';
        echo '<h4 style="margin-top:0;">Assessment ID: ' . htmlspecialchars($sub['id']) . ' | ' . htmlspecialchars($sub['organization_name']) . ' | ' . htmlspecialchars($sub['assessment_date']) . '</h4>';
        echo '<b>Location:</b> ' . htmlspecialchars($sub['location']) . '<br>';
        echo '<b>Submitted At:</b> ' . htmlspecialchars($sub['submitted_at']) . '<br>';
        // General Details
        if (!empty($sub['general_details'])) {
            $gd = json_decode($sub['general_details'], true);
            if ($gd) {
                echo '<details style="margin:1em 0;"><summary style="font-weight:bold;cursor:pointer;">General Details</summary>';
                echo '<ul style="margin:0.5em 0 0 1.5em;">';
                foreach ($gd as $k => $v) {
                    echo '<li><b>' . htmlspecialchars(ucwords(str_replace('_',' ', $k))) . ':</b> ' . nl2br(htmlspecialchars($v)) . '</li>';
                }
                echo '</ul></details>';
            }
        }
        // Meeting Members
        if (!empty($sub['meeting_members'])) {
            $mm = json_decode($sub['meeting_members'], true);
            if ($mm && is_array($mm)) {
                echo '<details><summary style="font-weight:bold;cursor:pointer;">Meeting Members</summary>';
                echo '<ul style="margin:0.5em 0 0 1.5em;">';
                foreach ($mm as $m) {
                    echo '<li>' . htmlspecialchars($m['name'] ?? '') . ' <small>(' . htmlspecialchars($m['designation'] ?? '') . ')</small></li>';
                }
                echo '</ul></details>';
            }
        }
        // Answers
        $answers = $pdo->prepare("SELECT * FROM answers WHERE submission_id = ? ORDER BY section_name, question_number+0, question_number");
        $answers->execute([$sub['id']]);
        $ans = $answers->fetchAll(PDO::FETCH_ASSOC);
        if ($ans) {
            $current_section = '';
            foreach ($ans as $a) {
                if ($a['section_name'] !== $current_section) {
                    if ($current_section !== '') echo '</table>';
                    $current_section = $a['section_name'];
                    echo '<h5 style="margin:1em 0 0.5em 0;">Section: ' . htmlspecialchars($current_section) . '</h5>';
                    // Fetch and display section descriptions
                    $descStmt = $pdo->prepare("SELECT fill_number, description FROM section_descriptions WHERE submission_id = ? AND section_name = ? ORDER BY fill_number");
                    $descStmt->execute([$sub['id'], $current_section]);
                    $descs = $descStmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($descs) {
                        echo '<div style="margin-bottom:1em; padding:0.5em; background:#eef;"><strong>Section Descriptions:</strong>';
                        foreach ($descs as $dr) {
                            echo '<p style="margin:0.5em 0;">Fill ' . intval($dr['fill_number']) . ': ' . nl2br(htmlspecialchars($dr['description'])) . '</p>';
                        }
                        echo '</div>';
                    }
                    echo '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;margin-bottom:1em;background:#fff;">';
                    echo '<tr style="background:#f1f1f1;"><th>Q#</th><th>Rating</th><th>Remarks</th><th>Image</th><th>Description</th></tr>';
                }
                // Before rendering editable fields, capture answer id safely
                $aid = isset($a['id']) ? $a['id'] : '';
                echo '<tr>';
                echo '<td>' . htmlspecialchars($a['question_number']) . '</td>';
                // Editable rating
                echo '<td><input type="number" name="answers[' . $aid . '][rating]" min="0" max="5" value="' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '') . '" style="width:4em;"></td>';
                // Editable remarks
                echo '<td><textarea name="answers[' . $aid . '][remarks]" rows="2" style="width:100%;">' . htmlspecialchars($a['remarks']) . '</textarea></td>';
                // Image link remains
                if ($a['image_path']) {
                    echo '<td><a href="../' . htmlspecialchars($a['image_path']) . '" target="_blank">View</a></td>';
                } else {
                    echo '<td>-</td>';
                }
                // Editable description
                echo '<td><textarea name="answers[' . $aid . '][description]" rows="2" style="width:100%;">' . htmlspecialchars($a['description']) . '</textarea></td>';
                echo '</tr>';
            }
            if ($current_section !== '') echo '</table>';
        }
        echo '<div style="margin:1em 0;">'
            . '<a href="download_pdf.php?id=' . $sub['id'] . '" class="btn btn-primary" style="margin-right:0.5em;" target="_blank">📄 Download PDF</a> '
            . '<button class="btn btn-primary" onclick="showGraph(' . $sub['id'] . ')">📊 View Graph</button>'
            . '</div>';
        echo '</div>';
    }
    // Add Save Changes button after all submissions
    echo '<div style="text-align:center;margin:1em 0;"><button type="submit" class="btn btn-success">Save Changes</button></div>';
    // Close form
    echo '</form>';
    echo '</div>';
} catch (Exception $e) {
    echo '<div style="color:red">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
