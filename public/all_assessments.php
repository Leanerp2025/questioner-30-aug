<?php
require_once __DIR__ . '/../lib/bootstrap.php';
ensure_schema();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle form submission for editing answers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'all_assessments_edit') {
    try {
        $pdo = db();
        $updatedCount = 0;
        $errors = [];
        $warnings = [];
        
        if (isset($_POST['answers']) && is_array($_POST['answers'])) {
            foreach ($_POST['answers'] as $answerId => $answerData) {
                $answerId = intval($answerId);
                
                // Validate answer ID
                if ($answerId <= 0) {
                    $errors[] = "Invalid answer ID: $answerId";
                    continue;
                }
                
                $rating = null;
                $remarks = '';
                
                // Handle rating
                if (isset($answerData['rating'])) {
                    if ($answerData['rating'] === '' || $answerData['rating'] === null) {
                        $rating = null;
                    } else {
                        $rating = intval($answerData['rating']);
                        if ($rating < 0 || $rating > 5) {
                            $errors[] = "Invalid rating for answer ID $answerId: Rating must be between 0 and 5";
                            continue;
                        }
                    }
                }
                
                // Handle remarks
                if (isset($answerData['remarks'])) {
                    $remarks = trim($answerData['remarks']);
                    // Limit remarks length to prevent database issues
                    if (strlen($remarks) > 65535) {
                        $warnings[] = "Remarks for answer ID $answerId truncated (too long)";
                        $remarks = substr($remarks, 0, 65535);
                    }
                }
                
                // Check if answer exists before updating
                $checkStmt = $pdo->prepare("SELECT id FROM answers WHERE id = ?");
                $checkStmt->execute([$answerId]);
                if ($checkStmt->rowCount() === 0) {
                    $errors[] = "Answer ID $answerId not found in database";
                    continue;
                }
                
                // Update the answer in the database
                $stmt = $pdo->prepare("UPDATE answers SET rating = ?, remarks = ? WHERE id = ?");
                if ($stmt->execute([$rating, $remarks, $answerId])) {
                    $updatedCount++;
                } else {
                    $errors[] = "Failed to update answer ID $answerId";
                }
            }
        } else {
            $warnings[] = "No answer data received";
        }
        
        // Show success/error/warning messages
        $messageType = '';
        $messageText = '';
        $messageStyle = '';
        
        if (!empty($errors)) {
            $messageType = 'error';
            $messageText = '❌ Errors occurred: ' . implode(', ', $errors);
            $messageStyle = 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;';
        } elseif ($updatedCount > 0) {
            $messageType = 'success';
            $messageText = 'Successfully updated answer(s) in the database.';
            $messageStyle = 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
            
            if (!empty($warnings)) {
                $messageText .= ' Warnings: ' . implode(', ', $warnings);
            }
        } elseif (!empty($warnings)) {
            $messageType = 'warning';
            $messageText = '⚠️ ' . implode(', ', $warnings);
            $messageStyle = 'background: #fff3cd; color: #856404; border: 1px solid #ffeaa7;';
        } else {
            $messageType = 'info';
            $messageText = 'ℹ️ No changes were made.';
            $messageStyle = 'background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb;';
        }
        
        if ($messageText) {
            // Show success message briefly before redirecting
            if ($messageType === 'success') {
                // For success, show a brief message then redirect
                echo '<div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1001; padding: 20px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); ' . $messageStyle . ' text-align: center; min-width: 300px;">';
                echo '<div style="font-size: 1.2em; margin-bottom: 10px;">' . $messageText . '</div>';
                echo '<div style="font-size: 0.9em; color: #666;">Redirecting to main page...</div>';
                echo '</div>';
                
                // Hide loading overlay
                echo '<script>document.getElementById("loading-overlay").style.display = "none";</script>';
                
                // Redirect after 2 seconds
                echo '<script>setTimeout(function() { window.location.href = "index.php?message=' . urlencode($messageText) . '&message_type=' . urlencode($messageType) . '"; }, 2000);</script>';
            } else {
                // For errors/warnings, show message on current page
                echo '<div style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1001; padding: 15px 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); ' . $messageStyle . '">';
                echo $messageText;
                echo '</div>';
            }
        }
        
    } catch (Exception $e) {
        echo '<div style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1001; background: #f8d7da; color: #721c24; padding: 15px 25px; border-radius: 8px; border: 1px solid #f5c6cb; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">';
        echo '❌ Database error: ' . htmlspecialchars($e->getMessage());
        echo '</div>';
    }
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
                    echo '<td><input type="number" name="answers[' . $aid . '][rating]" min="0" max="5" value="' . ($a['rating'] !== null ? htmlspecialchars($a['rating']) : '') . '" style="width:4em;">';
                    echo '<input type="hidden" name="answers[' . $aid . '][original_rating]" value="' . htmlspecialchars($a['rating']) . '">';
                    echo '</td>';
                    echo '<td><textarea name="answers[' . $aid . '][remarks]" rows="2" style="width:100%;">' . htmlspecialchars($a['remarks']) . '</textarea>';
                    echo '<input type="hidden" name="answers[' . $aid . '][original_remarks]" value="' . htmlspecialchars($a['remarks']) . '">';
                    echo '</td>';
                    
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
    echo '<button type="button" id="reset-changes" class="btn btn-warning" style="margin-left: 10px; font-size: 14px; padding: 8px 15px; border-radius: 15px; background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); border: none; color: white; box-shadow: 0 2px 10px rgba(255, 193, 7, 0.3);">🔄 Reset Changes</button>';
    echo '</div>';
    
    // Changes summary display
    echo '<div id="changes-summary" style="position: fixed; bottom: 100px; left: 50%; transform: translateX(-50%); z-index: 999; background: #e7f3ff; color: #0c5460; padding: 10px 20px; border-radius: 20px; border: 1px solid #bee5eb; display: none; font-size: 14px;">';
    echo '<span id="changes-count">0</span> change(s) detected';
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
    
    // Auto-hide success/error messages after 5 seconds
    setTimeout(function() {
        const messages = document.querySelectorAll("[style*=\'position: fixed\']");
        messages.forEach(function(msg) {
            if (msg.style.position === "fixed") {
                msg.style.display = "none";
            }
        });
        
        // Also hide loading overlay if it\'s still visible
        document.getElementById("loading-overlay").style.display = "none";
    }, 5000);
    
    // Hide loading overlay immediately when page loads
    document.addEventListener("DOMContentLoaded", function() {
        document.getElementById("loading-overlay").style.display = "none";
    });
    
    // Function to mark fields as changed
    function markAsChanged(input) {
        input.classList.add("changed");
        input.style.backgroundColor = "#fff3cd";
        input.style.borderColor = "#ffc107";
        updateChangesSummary();
    }
    
    // Function to mark fields as unchanged
    function markAsUnchanged(input) {
        input.classList.remove("changed");
        input.style.backgroundColor = "";
        input.style.borderColor = "";
        updateChangesSummary();
    }
    
    // Function to update changes summary
    function updateChangesSummary() {
        const changedInputs = document.querySelectorAll(".changed");
        const summary = document.getElementById("changes-summary");
        const countSpan = document.getElementById("changes-count");
        
        if (changedInputs.length > 0) {
            summary.style.display = "block";
            countSpan.textContent = changedInputs.length;
        } else {
            summary.style.display = "none";
        }
    }
    
    // Add change detection to all inputs
    document.addEventListener("DOMContentLoaded", function() {
        const inputs = document.querySelectorAll("input[type=\'number\'], textarea");
        inputs.forEach(function(input) {
            // Store original value
            input.dataset.originalValue = input.value;
            
            // Add change event listener
            input.addEventListener("input", function() {
                if (this.value !== this.dataset.originalValue) {
                    markAsChanged(this);
                } else {
                    markAsUnchanged(this);
                }
            });
            
            // Add blur event listener to handle empty values
            input.addEventListener("blur", function() {
                if (this.value === "" && this.dataset.originalValue === "") {
                    markAsUnchanged(this);
                }
            });
        });
    });
    
    // Add confirmation before saving
    document.getElementById("all_assessments_form").addEventListener("submit", function(e) {
        const changedInputs = document.querySelectorAll(".changed");
        
        if (changedInputs.length === 0) {
            e.preventDefault();
            alert("No changes detected. Nothing to save.");
            return false;
        }
        
        if (!confirm("Are you sure you want to save " + changedInputs.length + " change(s)? This will update the database.")) {
            e.preventDefault();
            return false;
        }
        
        // Show loading state
        const submitBtn = this.querySelector("button[type=\'submit\']");
        submitBtn.innerHTML = "💾 Saving...";
        submitBtn.disabled = true;
        
        // Show loading overlay
        document.getElementById("loading-overlay").style.display = "flex";
        
        // Prevent double submission
        this.dataset.submitting = "true";
        
        // Re-enable button after 3 seconds to prevent permanent disable
        setTimeout(() => {
            if (submitBtn.disabled) {
                submitBtn.innerHTML = "💾 Save All Changes";
                submitBtn.disabled = false;
                this.dataset.submitting = "false";
                document.getElementById("loading-overlay").style.display = "none";
            }
        }, 3000);
    });
    
    // Prevent form submission if already submitting
    document.getElementById("all_assessments_form").addEventListener("submit", function(e) {
        if (this.dataset.submitting === "true") {
            e.preventDefault();
            return false;
        }
    });
    
    // Add reset changes functionality
    document.getElementById("reset-changes").addEventListener("click", function() {
        if (confirm("Are you sure you want to reset all changes? This will restore all fields to their original values.")) {
            const inputs = document.querySelectorAll("input[type=\'number\'], textarea");
            inputs.forEach(function(input) {
                input.value = input.dataset.originalValue;
                markAsUnchanged(input);
            });
            updateChangesSummary();
        }
    });
    </script>';
    
    // Add CSS for changed fields
    echo '<style>
    .changed {
        background-color: #fff3cd !important;
        border-color: #ffc107 !important;
        box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25) !important;
    }
    
    input[type="number"], textarea {
        transition: all 0.3s ease;
    }
    
    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 10000;
    }
    
    .loading-spinner {
        background: white;
        padding: 30px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    }
    
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #28a745;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin: 0 auto 15px;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>';
    
    // Add loading overlay
    echo '<div id="loading-overlay" class="loading-overlay">';
    echo '<div class="loading-spinner">';
    echo '<div class="spinner"></div>';
    echo '<div>Saving changes to database...</div>';
    echo '</div>';
    echo '</div>';
    
} catch (Exception $e) {
    echo '<div style="color:red">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

