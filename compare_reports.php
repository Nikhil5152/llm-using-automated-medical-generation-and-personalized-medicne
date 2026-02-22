<?php
require_once 'config.php';
requireLogin();

if (!isset($_GET['current']) || !isset($_GET['previous'])) {
    header('Location: dashboard.php');
    exit();
}

$current_id = intval($_GET['current']);
$previous_id = intval($_GET['previous']);

$conn = getDatabaseConnection();

// Get both reports with patient data
$stmt = $conn->prepare("
    SELECT mr.*, p.name, p.age, p.gender, p.email, p.phone, p.dob, p.description 
    FROM medical_reports mr 
    JOIN patients p ON mr.patient_id = p.patient_id 
    WHERE mr.report_id = ? AND (mr.user_id = ? OR ? = 1)
");
$is_admin = isAdmin() ? 1 : 0;

// Get current report
$stmt->bind_param("iii", $current_id, $_SESSION['user_id'], $is_admin);
$stmt->execute();
$current_report = $stmt->get_result()->fetch_assoc();

// Get previous report
$stmt->bind_param("iii", $previous_id, $_SESSION['user_id'], $is_admin);
$stmt->execute();
$previous_report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current_report || !$previous_report) {
    die("One or both reports not found or access denied");
}

// Get symptoms for both reports
function getReportSymptoms($conn, $patient_id) {
    $stmt = $conn->prepare("
        SELECT s.symptom_name 
        FROM symptoms s 
        JOIN patient_symptoms ps ON s.symptom_id = ps.symptom_id 
        WHERE ps.patient_id = ?
    ");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $symptoms = [];
    while ($row = $result->fetch_assoc()) {
        $symptoms[] = $row['symptom_name'];
    }
    $stmt->close();
    return $symptoms;
}

// Get vital signs for both reports
function getReportVitalSigns($conn, $patient_id) {
    $stmt = $conn->prepare("
        SELECT * FROM vital_signs 
        WHERE patient_id = ? 
        ORDER BY recorded_at DESC 
        LIMIT 1
    ");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result;
}

$current_symptoms = getReportSymptoms($conn, $current_report['patient_id']);
$previous_symptoms = getReportSymptoms($conn, $previous_report['patient_id']);
$current_vitals = getReportVitalSigns($conn, $current_report['patient_id']);
$previous_vitals = getReportVitalSigns($conn, $previous_report['patient_id']);

$current_conditions = json_decode($current_report['possible_conditions'], true);
$previous_conditions = json_decode($previous_report['possible_conditions'], true);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Comparison - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .comparison-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        .report-column {
            border: 2px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            background: white;
        }
        
        .current-report {
            border-color: var(--primary-color);
        }
        
        .previous-report {
            border-color: var(--text-secondary);
        }
        
        .column-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 6px;
        }
        
        .current-header {
            background: var(--primary-color);
            color: white;
        }
        
        .previous-header {
            background: var(--text-secondary);
            color: white;
        }
        
        .comparison-section {
            margin-bottom: 25px;
        }
        
        .improvement-indicator {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .improved { background: #d4edda; color: #155724; }
        .stable { background: #d1ecf1; color: #0c5460; }
        .worsened { background: #f8d7da; color: #721c24; }
        
        @media print {
            .navbar, .no-print { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body>
    <nav class="navbar no-print">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="nav-link">Dashboard</a>
                <a href="history.php" class="nav-link">History</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>Report Comparison</h1>
            <p class="page-subtitle">Side-by-side comparison of patient reports</p>
        </div>
        
        <div class="report-actions no-print">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Comparison
            </button>
            <a href="view_report.php?id=<?php echo $current_id; ?>" class="btn btn-secondary">Back to Current Report</a>
        </div>
        
        <div class="comparison-container">
            <div class="report-column current-report">
                <div class="column-header current-header">
                    <h3>Current Report #<?php echo $current_id; ?></h3>
                    <p><?php echo date('M d, Y', strtotime($current_report['generated_at'])); ?></p>
                </div>
                
                <div class="comparison-section">
                    <h4>Patient Info:</h4>
                    <p><strong><?php echo htmlspecialchars($current_report['name']); ?></strong>, <?php echo $current_report['age']; ?>y, <?php echo $current_report['gender']; ?></p>
                </div>
                
                <?php if ($current_vitals): ?>
                <div class="comparison-section">
                    <h4>Vital Signs:</h4>
                    <?php if ($current_vitals['systolic_bp']): ?>
                    <p>BP: <?php echo $current_vitals['systolic_bp']; ?>/<?php echo $current_vitals['diastolic_bp']; ?> mmHg
                        <?php if ($previous_vitals && $previous_vitals['systolic_bp']): ?>
                            <?php 
                            $bp_change = ($current_vitals['systolic_bp'] - $previous_vitals['systolic_bp']);
                            if ($bp_change > 5): ?>
                                <span class="improvement-indicator worsened"><i class="fas fa-arrow-up"></i> Higher</span>
                            <?php elseif ($bp_change < -5): ?>
                                <span class="improvement-indicator improved"><i class="fas fa-arrow-down"></i> Lower</span>
                            <?php else: ?>
                                <span class="improvement-indicator stable"><i class="fas fa-arrow-right"></i> Stable</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if ($current_vitals['heart_rate']): ?>
                    <p>HR: <?php echo $current_vitals['heart_rate']; ?> bpm
                        <?php if ($previous_vitals && $previous_vitals['heart_rate']): ?>
                            <?php 
                            $hr_change = ($current_vitals['heart_rate'] - $previous_vitals['heart_rate']);
                            if (abs($hr_change) <= 5): ?>
                                <span class="improvement-indicator stable"><i class="fas fa-arrow-right"></i> Stable</span>
                            <?php elseif ($hr_change > 0): ?>
                                <span class="improvement-indicator worsened"><i class="fas fa-arrow-up"></i> Higher</span>
                            <?php else: ?>
                                <span class="improvement-indicator improved"><i class="fas fa-arrow-down"></i> Lower</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if ($current_vitals['temperature']): ?>
                    <p>Temp: <?php echo $current_vitals['temperature']; ?>°F
                        <?php if ($previous_vitals && $previous_vitals['temperature']): ?>
                            <?php 
                            $temp_change = ($current_vitals['temperature'] - $previous_vitals['temperature']);
                            if ($temp_change > 1): ?>
                                <span class="improvement-indicator worsened"><i class="fas fa-arrow-up"></i> Higher</span>
                            <?php elseif ($temp_change < -1): ?>
                                <span class="improvement-indicator improved"><i class="fas fa-arrow-down"></i> Lower</span>
                            <?php else: ?>
                                <span class="improvement-indicator stable"><i class="fas fa-arrow-right"></i> Stable</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="comparison-section">
                    <h4>Symptoms:</h4>
                    <p><?php echo implode(', ', $current_symptoms); ?></p>
                </div>
                
                <div class="comparison-section">
                    <h4>Summary:</h4>
                    <p><?php echo nl2br(htmlspecialchars($current_report['summary'])); ?></p>
                </div>
                
                <?php if (!empty($current_conditions)): ?>
                <div class="comparison-section">
                    <h4>Top Conditions:</h4>
                    <?php foreach (array_slice($current_conditions, 0, 3) as $condition): ?>
                    <p>• <?php echo htmlspecialchars($condition['condition']); ?> (<?php echo number_format($condition['confidence'] * 100, 0); ?>%)</p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Current Medications/Treatments -->
                <div class="comparison-section">
                    <h4>Medications:</h4>
                    <?php if (!empty($current_report['recommended_medications'])): ?>
                        <?php 
                        $current_meds = explode(';', $current_report['recommended_medications']);
                        foreach (array_slice($current_meds, 0, 3) as $med): 
                            if (trim($med)):
                        ?>
                            <p>• <?php echo htmlspecialchars(trim($med)); ?></p>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    <?php elseif (isset($current_report_data['prescription_medications']) && !empty($current_report_data['prescription_medications'])): ?>
                        <?php foreach (array_slice($current_report_data['prescription_medications'], 0, 3) as $med): ?>
                            <p>• <?php echo htmlspecialchars(is_array($med) ? $med['medication'] ?? 'Medication' : $med); ?></p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>• No medications prescribed</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="report-column previous-report">
                <div class="column-header previous-header">
                    <h3>Previous Report #<?php echo $previous_id; ?></h3>
                    <p><?php echo date('M d, Y', strtotime($previous_report['generated_at'])); ?></p>
                </div>
                
                <div class="comparison-section">
                    <h4>Patient Info:</h4>
                    <p><strong><?php echo htmlspecialchars($previous_report['name']); ?></strong>, <?php echo $previous_report['age']; ?>y, <?php echo $previous_report['gender']; ?></p>
                </div>
                
                <?php if ($previous_vitals): ?>
                <div class="comparison-section">
                    <h4>Vital Signs:</h4>
                    <?php if ($previous_vitals['systolic_bp']): ?>
                    <p>BP: <?php echo $previous_vitals['systolic_bp']; ?>/<?php echo $previous_vitals['diastolic_bp']; ?> mmHg</p>
                    <?php endif; ?>
                    <?php if ($previous_vitals['heart_rate']): ?>
                    <p>HR: <?php echo $previous_vitals['heart_rate']; ?> bpm</p>
                    <?php endif; ?>
                    <?php if ($previous_vitals['temperature']): ?>
                    <p>Temp: <?php echo $previous_vitals['temperature']; ?>°F</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="comparison-section">
                    <h4>Symptoms:</h4>
                    <p><?php echo implode(', ', $previous_symptoms); ?></p>
                </div>
                
                <div class="comparison-section">
                    <h4>Summary:</h4>
                    <p><?php echo nl2br(htmlspecialchars($previous_report['summary'])); ?></p>
                </div>
                
                <?php if (!empty($previous_conditions)): ?>
                <div class="comparison-section">
                    <h4>Top Conditions:</h4>
                    <?php foreach (array_slice($previous_conditions, 0, 3) as $condition): ?>
                    <p>• <?php echo htmlspecialchars($condition['condition']); ?> (<?php echo number_format($condition['confidence'] * 100, 0); ?>%)</p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Previous Medications/Treatments -->
                <div class="comparison-section">
                    <h4>Medications:</h4>
                    <?php if (!empty($previous_report['recommended_medications'])): ?>
                        <?php 
                        $previous_meds = explode(';', $previous_report['recommended_medications']);
                        foreach (array_slice($previous_meds, 0, 3) as $med): 
                            if (trim($med)):
                        ?>
                            <p>• <?php echo htmlspecialchars(trim($med)); ?></p>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    <?php elseif (isset($previous_report_data['prescription_medications']) && !empty($previous_report_data['prescription_medications'])): ?>
                        <?php foreach (array_slice($previous_report_data['prescription_medications'], 0, 3) as $med): ?>
                            <p>• <?php echo htmlspecialchars(is_array($med) ? $med['medication'] ?? 'Medication' : $med); ?></p>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>• No medications prescribed</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="comparison-summary" style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3>Comprehensive Progress Analysis:</h3>
            <?php
            $symptom_diff = array_diff($current_symptoms, $previous_symptoms);
            $resolved_symptoms = array_diff($previous_symptoms, $current_symptoms);
            
            // Analyze clinical assessment changes
            $current_assessment = $current_report_data['clinical_assessment'] ?? $current_report['summary'] ?? '';
            $previous_assessment = $previous_report_data['clinical_assessment'] ?? $previous_report['summary'] ?? '';
            
            // Simple progress indicators based on keywords
            $improvement_keywords = ['better', 'improved', 'resolved', 'recovery', 'healing', 'fine', 'good'];
            $worsening_keywords = ['worse', 'worsened', 'severe', 'acute', 'critical', 'deteriorated'];
            
            $shows_improvement = false;
            $shows_worsening = false;
            
            foreach ($improvement_keywords as $keyword) {
                if (stripos($current_assessment, $keyword) !== false) {
                    $shows_improvement = true;
                    break;
                }
            }
            
            foreach ($worsening_keywords as $keyword) {
                if (stripos($current_assessment, $keyword) !== false) {
                    $shows_worsening = true;
                    break;
                }
            }
            
            // Analyze medication changes
            $current_meds = [];
            $previous_meds = [];
            
            if (!empty($current_report['recommended_medications'])) {
                $current_meds = array_map('trim', explode(';', $current_report['recommended_medications']));
                $current_meds = array_filter($current_meds);
            }
            
            if (!empty($previous_report['recommended_medications'])) {
                $previous_meds = array_map('trim', explode(';', $previous_report['recommended_medications']));
                $previous_meds = array_filter($previous_meds);
            }
            
            $new_meds = array_diff($current_meds, $previous_meds);
            $discontinued_meds = array_diff($previous_meds, $current_meds);
            ?>
            
            <!-- Symptom Changes -->
            <?php if (!empty($resolved_symptoms)): ?>
            <p><strong><i class="fas fa-check-circle text-success"></i> Resolved Symptoms:</strong> <span class="improvement-indicator improved"><i class="fas fa-check"></i> <?php echo implode(', ', $resolved_symptoms); ?></span></p>
            <?php endif; ?>
            
            <?php if (!empty($symptom_diff)): ?>
            <p><strong><i class="fas fa-exclamation-circle text-warning"></i> New Symptoms:</strong> <span class="improvement-indicator worsened"><i class="fas fa-exclamation"></i> <?php echo implode(', ', $symptom_diff); ?></span></p>
            <?php endif; ?>
            
            <!-- Clinical Progress -->
            <?php if ($shows_improvement): ?>
            <p><strong><i class="fas fa-chart-line text-success"></i> Clinical Progress:</strong> <span class="improvement-indicator improved"><i class="fas fa-check"></i> Patient showing signs of improvement</span></p>
            <?php elseif ($shows_worsening): ?>
            <p><strong><i class="fas fa-chart-line text-danger"></i> Clinical Status:</strong> <span class="improvement-indicator worsened"><i class="fas fa-exclamation"></i> Condition may be worsening</span></p>
            <?php endif; ?>
            
            <!-- Medication Changes -->
            <?php if (!empty($new_meds)): ?>
            <p><strong><i class="fas fa-pills text-info"></i> New Medications:</strong> <span class="improvement-indicator stable"><i class="fas fa-plus"></i> <?php echo implode(', ', array_slice($new_meds, 0, 2)); ?><?php echo count($new_meds) > 2 ? ' (+' . (count($new_meds)-2) . ' more)' : ''; ?></span></p>
            <?php endif; ?>
            
            <?php if (!empty($discontinued_meds)): ?>
            <p><strong><i class="fas fa-ban text-secondary"></i> Discontinued:</strong> <span class="improvement-indicator improved"><i class="fas fa-minus"></i> <?php echo implode(', ', array_slice($discontinued_meds, 0, 2)); ?><?php echo count($discontinued_meds) > 2 ? ' (+' . (count($discontinued_meds)-2) . ' more)' : ''; ?></span></p>
            <?php endif; ?>
            
            <?php if (empty($new_meds) && empty($discontinued_meds) && !empty($current_meds) && !empty($previous_meds)): ?>
            <p><strong><i class="fas fa-pills text-info"></i> Medications:</strong> <span class="improvement-indicator stable"><i class="fas fa-arrow-right"></i> Treatment plan unchanged</span></p>
            <?php elseif (empty($current_meds) && !empty($previous_meds)): ?>
            <p><strong><i class="fas fa-pills text-info"></i> Treatment Status:</strong> <span class="improvement-indicator improved"><i class="fas fa-check"></i> No medications needed (improvement)</span></p>
            <?php elseif (!empty($current_meds) && empty($previous_meds)): ?>
            <p><strong><i class="fas fa-pills text-info"></i> Treatment Started:</strong> <span class="improvement-indicator stable"><i class="fas fa-plus"></i> New treatment initiated</span></p>
            <?php endif; ?>
            
            <!-- Condition Changes -->
            <?php 
            $current_top_condition = !empty($current_conditions) ? $current_conditions[0]['condition'] : 'Unknown';
            $previous_top_condition = !empty($previous_conditions) ? $previous_conditions[0]['condition'] : 'Unknown';
            ?>
            <?php if ($current_top_condition !== $previous_top_condition): ?>
            <p><strong><i class="fas fa-sync-alt text-primary"></i> Primary Diagnosis:</strong> <span class="improvement-indicator stable">Changed from "<?php echo htmlspecialchars($previous_top_condition); ?>" to "<?php echo htmlspecialchars($current_top_condition); ?>"</span></p>
            <?php endif; ?>
            
            <!-- Overall Assessment -->
            <?php if (empty($symptom_diff) && empty($resolved_symptoms) && !$shows_improvement && !$shows_worsening): ?>
            <p><strong><i class="fas fa-chart-bar text-primary"></i> Overall Status:</strong> <span class="improvement-indicator stable"><i class="fas fa-arrow-right"></i> Condition remains stable</span></p>
            <?php endif; ?>
            
            <!-- Follow-up Context -->
            <?php if ($current_report['is_follow_up'] && !empty($current_report['follow_up_reason'])): ?>
            <div style="margin-top: 15px; padding: 10px; background: #e3f2fd; border-radius: 5px;">
                <p><strong><i class="fas fa-clipboard-list text-info"></i> Follow-up Context:</strong> <?php echo htmlspecialchars($current_report['follow_up_reason']); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>