<?php
require_once 'config.php';
requireLogin();

// Prevent caching to ensure fresh data
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$report_id = intval($_GET['id']);
$conn = getDatabaseConnection();

// Get report with patient data and follow-up information
$stmt = $conn->prepare("
    SELECT mr.*, p.name, p.age, p.gender, p.email, p.phone, p.dob, p.description,
           prev_mr.report_id as prev_report_id, prev_p.name as prev_patient_name
    FROM medical_reports mr 
    JOIN patients p ON mr.patient_id = p.patient_id 
    LEFT JOIN medical_reports prev_mr ON mr.follow_up_to = prev_mr.report_id
    LEFT JOIN patients prev_p ON prev_mr.patient_id = prev_p.patient_id
    WHERE mr.report_id = ? AND (mr.user_id = ? OR ? = 1)
");
$is_admin = isAdmin() ? 1 : 0;
$stmt->bind_param("iii", $report_id, $_SESSION['user_id'], $is_admin);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Report not found or access denied");
}

$report = $result->fetch_assoc();
$stmt->close();

// Get symptoms
$stmt = $conn->prepare("
    SELECT s.symptom_name 
    FROM symptoms s 
    JOIN patient_symptoms ps ON s.symptom_id = ps.symptom_id 
    WHERE ps.patient_id = ?
");
$stmt->bind_param("i", $report['patient_id']);
$stmt->execute();
$result = $stmt->get_result();
$symptoms = [];
while ($row = $result->fetch_assoc()) {
    $symptoms[] = $row['symptom_name'];
}
$stmt->close();

// Get vital signs
$stmt = $conn->prepare("
    SELECT * FROM vital_signs 
    WHERE patient_id = ? 
    ORDER BY recorded_at DESC 
    LIMIT 1
");
$stmt->bind_param("i", $report['patient_id']);
$stmt->execute();
$vital_signs = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get allergies
$stmt = $conn->prepare("
    SELECT allergen, severity, reaction 
    FROM allergies 
    WHERE patient_id = ?
");
$stmt->bind_param("i", $report['patient_id']);
$stmt->execute();
$result = $stmt->get_result();
$allergies = [];
while ($row = $result->fetch_assoc()) {
    $allergies[] = $row;
}
$stmt->close();

// Get current medications
$stmt = $conn->prepare("
    SELECT medication_name, dosage, frequency 
    FROM medications 
    WHERE patient_id = ?
");
$stmt->bind_param("i", $report['patient_id']);
$stmt->execute();
$result = $stmt->get_result();
$medications = [];
while ($row = $result->fetch_assoc()) {
    $medications[] = $row;
}
$stmt->close();

// Parse report data
$report_data = json_decode($report['report_data'], true);
$possible_conditions = json_decode($report['possible_conditions'], true);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Report #<?php echo $report_id; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        @media print {
            .navbar, .no-print { display: none; }
            body { 
                background: white; 
                font-size: 9px;
                line-height: 1.2;
                margin: 0;
                padding: 8px;
            }
            
            .container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            
            .medical-report {
                font-size: 9px;
                padding: 10px;
                margin: 0;
                page-break-inside: auto;
            }
            
            .prescription-header {
                margin-bottom: 10px;
                padding-bottom: 6px;
                border-bottom: 2px solid #2563eb;
            }
            
            .prescription-header h1 {
                font-size: 16px;
                margin-bottom: 3px;
                color: #2563eb;
            }
            
            .clinic-details p {
                font-size: 8px;
                margin: 1px 0;
                line-height: 1.1;
            }
            
            .report-meta {
                font-size: 8px;
            }
            
            .section-title {
                font-size: 10px;
                margin: 6px 0 3px 0;
                color: #2563eb;
                border-bottom: 1px solid #e5e7eb;
                padding-bottom: 1px;
            }
            
            .patient-details-section,
            .vital-signs-section,
            .allergies-section,
            .medications-section,
            .symptoms-section,
            .summary-section,
            .conditions-section,
            .tests-section,
            .remedies-section,
            .lifestyle-section,
            .followup-section,
            .education-section {
                margin-bottom: 6px;
                page-break-inside: avoid;
            }
            
            .info-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .info-table td {
                padding: 1px 6px 1px 0;
                font-size: 8px;
                vertical-align: top;
            }
            
            .info-table .label {
                width: 80px;
                font-weight: bold;
            }
            
            .vital-signs-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 4px;
                font-size: 8px;
            }
            
            .vital-item {
                padding: 2px;
                background: #f8f9fa;
                font-size: 7px;
            }
            
            .prescription-list {
                margin: 0;
                padding-left: 15px;
            }
            
            .prescription-list li {
                font-size: 8px;
                margin-bottom: 2px;
                line-height: 1.1;
            }
            
            .prescription-table {
                font-size: 8px;
                width: 100%;
                border-collapse: collapse;
            }
            
            .prescription-table th,
            .prescription-table td {
                padding: 2px 4px;
                border: 1px solid #e5e7eb;
                font-size: 7px;
            }
            
            .prescription-table th {
                background: #f8f9fa;
                font-weight: bold;
            }
            
            .summary-text,
            .followup-text,
            .education-text {
                font-size: 8px;
                line-height: 1.2;
                margin-bottom: 4px;
            }
            
            .symptoms-text {
                font-size: 8px;
                line-height: 1.1;
                background: #f8f9fa;
                padding: 4px;
                margin-bottom: 6px;
            }
            
            .allergy-item {
                display: inline-block;
                margin-right: 10px;
                font-size: 8px;
            }
            
            .medication-item {
                font-size: 8px;
                margin-bottom: 1px;
            }
            
            .report-footer {
                margin-top: 8px;
                border-top: 1px solid #e5e7eb;
                padding-top: 4px;
                font-size: 7px;
            }
            
            .disclaimer {
                font-size: 7px;
                color: #6b7280;
                line-height: 1.1;
                margin-bottom: 2px;
            }
            
            .report-date {
                font-size: 7px;
            }
            
            .brand-info {
                font-size: 7px;
            }
            
            /* Compact two-column layout for some sections */
            .patient-details-table {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                margin-bottom: 8px;
            }
            
            /* Ensure content fits on one page */
            .medical-report {
                max-height: none;
                overflow: visible;
            }
            
            /* Force page breaks */
            .force-page-break {
                page-break-before: always;
            }
            
            /* Prevent orphans and widows */
            p, div, li {
                orphans: 2;
                widows: 2;
            }
            
            /* Compact confidence scores */
            .confidence-score {
                font-size: 7px;
                font-weight: bold;
            }
            
            /* Reduce spacing for bullet points */
            .bullet-point {
                margin-right: 4px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar no-print">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="nav-link" data-testid="dashboard-link">Dashboard</a>
                <a href="report_form.php" class="nav-link" data-testid="new-report-link">New Report</a>
                <?php if (!isAdmin()): ?>
                <a href="history.php" class="nav-link" data-testid="history-link">History</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container report-container">
        <div class="report-actions no-print">
            <button onclick="window.print()" class="btn btn-primary" data-testid="print-btn">
                <i class="fas fa-print"></i> Print / Save as PDF
            </button>
            <?php if ($report['is_follow_up'] && $report['follow_up_to']): ?>
            <a href="compare_reports.php?current=<?php echo $report_id; ?>&previous=<?php echo $report['follow_up_to']; ?>" class="btn btn-success" data-testid="compare-btn">
                Compare with Previous
            </a>
            <?php endif; ?>
            <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'history.php'; ?>" class="btn btn-secondary" data-testid="back-btn">← Back</a>
        </div>
        
        <div class="medical-report prescription-format" data-testid="medical-report">
            <div class="prescription-header">
                <div class="clinic-info">
                    <h1><i class="fas fa-file-medical"></i> Medical Report</h1>
                    <div class="clinic-details">
                        <p><strong>Medical Report Generation System</strong></p>
                        <p><i class="fas fa-globe"></i> Website: <strong>localhost/medical-reports</strong></p>
                        <p><i class="fas fa-robot"></i> AI-Powered Healthcare Analysis Platform</p>
                        <p><i class="fas fa-envelope"></i> Contact: support@medical-reports.com | <i class="fas fa-phone"></i> 1-800-MED-REPORTS</p>
                    </div>
                </div>
                <div class="report-meta">
                    <div class="report-id"><strong>Report ID:</strong> #<?php echo $report['report_id']; ?></div>
                    <div class="report-date"><strong>Date:</strong> <?php echo date('m/d/Y', strtotime($report['generated_at'])); ?></div>
                    <div class="report-time"><strong>Time:</strong> <?php echo date('H:i A', strtotime($report['generated_at'])); ?></div>
                </div>
            </div>
            
            <?php if ($report['is_follow_up'] && $report['follow_up_to']): ?>
            <div class="followup-info-section">
                <h2 class="section-title">Follow-up Information:</h2>
                <div class="followup-details">
                    <p><strong>This is a follow-up to:</strong> Report #<?php echo $report['follow_up_to']; ?> 
                       <?php if ($report['prev_patient_name']): ?>
                           for <?php echo htmlspecialchars($report['prev_patient_name']); ?>
                       <?php endif; ?>
                    </p>
                    <?php if ($report['follow_up_reason']): ?>
                    <p><strong>Follow-up reason:</strong> <?php echo nl2br(htmlspecialchars($report['follow_up_reason'])); ?></p>
                    <?php endif; ?>
                    <p><a href="view_report.php?id=<?php echo $report['follow_up_to']; ?>" class="previous-report-link">
                        View Previous Report #<?php echo $report['follow_up_to']; ?>
                    </a></p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="patient-details-section">
                <h2 class="section-title"><i class="fas fa-user"></i> Patient Details:</h2>
                <div class="patient-details-table">
                    <table class="info-table">
                        <tr>
                            <td class="label">Name:</td>
                            <td class="value"><?php echo htmlspecialchars($report['name']); ?></td>
                        </tr>
                        <tr>
                            <td class="label">Age:</td>
                            <td class="value"><?php echo $report['age']; ?></td>
                        </tr>
                        <tr>
                            <td class="label">Sex:</td>
                            <td class="value"><?php echo $report['gender']; ?></td>
                        </tr>
                        <?php if ($report['phone']): ?>
                        <tr>
                            <td class="label">Phone:</td>
                            <td class="value"><?php echo htmlspecialchars($report['phone']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($report['email']): ?>
                        <tr>
                            <td class="label">Email:</td>
                            <td class="value"><?php echo htmlspecialchars($report['email']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <?php if ($vital_signs): ?>
            <div class="vital-signs-section">
                <h2 class="section-title"><i class="fas fa-heartbeat"></i> Vital Signs:</h2>
                <div class="vital-signs-display">
                    <div class="vital-signs-grid">
                        <?php if ($vital_signs['systolic_bp'] && $vital_signs['diastolic_bp']): ?>
                        <div class="vital-item">
                            <span><strong><i class="fas fa-stethoscope"></i> BP:</strong> <?php echo $vital_signs['systolic_bp']; ?>/<?php echo $vital_signs['diastolic_bp']; ?> mmHg</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vital_signs['heart_rate']): ?>
                        <div class="vital-item">
                            <span><strong><i class="fas fa-heartbeat"></i> HR:</strong> <?php echo $vital_signs['heart_rate']; ?> bpm</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vital_signs['temperature']): ?>
                        <div class="vital-item">
                            <span><strong><i class="fas fa-thermometer-half"></i> Temp:</strong> <?php echo $vital_signs['temperature']; ?>°F</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vital_signs['weight']): ?>
                        <div class="vital-item">
                            <span><strong><i class="fas fa-weight"></i> Weight:</strong> <?php echo $vital_signs['weight']; ?> lbs</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vital_signs['height']): ?>
                        <div class="vital-item">
                            <span><strong><i class="fas fa-ruler-vertical"></i> Height:</strong> <?php echo $vital_signs['height']; ?> inches</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vital_signs['oxygen_saturation']): ?>
                        <div class="vital-item">
                            <span><strong>O2 Saturation:</strong></span>
                            <span><?php echo $vital_signs['oxygen_saturation']; ?>%</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <p class="vital-recorded-time">
                        <small>Recorded: <?php echo date('M d, Y H:i A', strtotime($vital_signs['recorded_at'])); ?></small>
                    </p>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($allergies) || !empty($medications)): ?>
            <div class="medical-info-section">
                <?php if (!empty($allergies)): ?>
                <h2 class="section-title"><i class="fas fa-exclamation-triangle"></i> Known Allergies:</h2>
                <div class="allergies-list">
                    <?php foreach ($allergies as $allergy): ?>
                    <div class="allergy-item">
                        <strong><?php echo htmlspecialchars($allergy['allergen']); ?></strong>
                        <?php if ($allergy['severity']): ?>
                            <span class="allergy-severity severity-<?php echo strtolower($allergy['severity']); ?>">
                                (<?php echo $allergy['severity']; ?>)
                            </span>
                        <?php endif; ?>
                        <?php if ($allergy['reaction']): ?>
                            <span class="allergy-reaction"> - <?php echo htmlspecialchars($allergy['reaction']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($medications)): ?>
                <h2 class="section-title" style="margin-top: 20px;"><i class="fas fa-pills"></i> Current Medications:</h2>
                <div class="medications-list">
                    <?php foreach ($medications as $medication): ?>
                    <div class="medication-item">
                        <strong><?php echo htmlspecialchars($medication['medication_name']); ?></strong>
                        <?php if ($medication['dosage']): ?>
                            <span class="medication-dosage"><?php echo htmlspecialchars($medication['dosage']); ?></span>
                        <?php endif; ?>
                        <?php if ($medication['frequency']): ?>
                            <span class="medication-frequency"><?php echo htmlspecialchars($medication['frequency']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="symptoms-section">
                <h2 class="section-title"><i class="fas fa-band-aid"></i> Chief Complaints:</h2>
                <div class="symptoms-description">
                    <?php 
                    $symptom_text = implode(' and ', $symptoms);
                    if ($report['description']) {
                        echo htmlspecialchars($symptom_text) . ' for ' . htmlspecialchars($report['description']);
                    } else {
                        echo htmlspecialchars($symptom_text);
                    }
                    ?>
                </div>
            </div>
            
            <div class="summary-section">
                <h2 class="section-title"><i class="fas fa-clipboard-list"></i> Clinical Assessment:</h2>
                <div class="summary-text">
                    <?php echo nl2br(htmlspecialchars($report['summary'])); ?>
                </div>
            </div>
            
            <?php if (!empty($possible_conditions)): ?>
            <div class="conditions-section">
                <h2 class="section-title"><i class="fas fa-search"></i> Differential Diagnosis:</h2>
                <div class="conditions-table-wrapper">
                    <table class="prescription-table">
                        <thead>
                            <tr>
                                <th style="text-align: left;">Condition</th>
                                <th style="text-align: center;">Confidence</th>
                                <th style="text-align: left;">Reasoning</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($possible_conditions as $condition): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($condition['condition']); ?></strong></td>
                                <td style="text-align: center;">
                                    <span class="confidence-score"><?php echo number_format($condition['confidence'] * 100, 2); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($condition['reasoning']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($report['recommended_tests'])): ?>
            <div class="tests-section">
                <h2 class="section-title"><i class="fas fa-vial"></i> Diagnostic Tests:</h2>
                <ul class="prescription-list">
                    <?php 
                    // Handle both string and array data for recommended tests
                    if (is_array($report['recommended_tests'])) {
                        $tests = $report['recommended_tests'];
                    } else {
                        $tests = explode(';', $report['recommended_tests']);
                    }
                    
                    foreach ($tests as $test): 
                        if (is_array($test)) {
                            $test_str = implode(' - ', $test);
                        } else {
                            $test_str = trim($test);
                        }
                        if ($test_str):
                    ?>
                        <li><span class="bullet-point">•</span> <?php echo htmlspecialchars($test_str); ?></li>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($report['recommended_medications'])): ?>
            <div class="medications-section">
                <h2 class="section-title"><i class="fas fa-pills"></i> Prescribed Medications:</h2>
                <ul class="prescription-list">
                    <?php 
                    // Handle both string and array data for recommended medications
                    if (is_array($report['recommended_medications'])) {
                        $medications = $report['recommended_medications'];
                    } else {
                        $medications = explode(';', $report['recommended_medications']);
                    }
                    
                    foreach ($medications as $medication): 
                        if (is_array($medication)) {
                            $medication_str = implode(' - ', $medication);
                        } else {
                            $medication_str = trim($medication);
                        }
                        if ($medication_str):
                    ?>
                        <li><span class="bullet-point">•</span> <?php echo htmlspecialchars($medication_str); ?></li>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (isset($report_data['home_remedies']) && !empty($report_data['home_remedies'])): ?>
            <div class="remedies-section">
                <h2 class="section-title"><i class="fas fa-home"></i> Home Remedies & Self-Care:</h2>
                <ul class="prescription-list">
                    <?php foreach ($report_data['home_remedies'] as $remedy): ?>
                        <li><span class="bullet-point">•</span> <?php echo htmlspecialchars(is_array($remedy) ? implode(' - ', $remedy) : $remedy); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (isset($report_data['lifestyle_recommendations']) && !empty($report_data['lifestyle_recommendations'])): ?>
            <div class="lifestyle-section">
                <h2 class="section-title"><i class="fas fa-leaf"></i> Lifestyle Recommendations:</h2>
                <ul class="prescription-list">
                    <?php foreach ($report_data['lifestyle_recommendations'] as $recommendation): ?>
                        <li><span class="bullet-point">•</span> <?php echo htmlspecialchars(is_array($recommendation) ? implode(' - ', $recommendation) : $recommendation); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (isset($report_data['follow_up_care']) && !empty($report_data['follow_up_care'])): ?>
            <div class="followup-section">
                <h2 class="section-title"><i class="fas fa-calendar-alt"></i> Follow-up Care Instructions:</h2>
                <div class="followup-text">
                    <?php echo nl2br(htmlspecialchars($report_data['follow_up_care'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (isset($report_data['patient_education']) && !empty($report_data['patient_education'])): ?>
            <div class="education-section">
                <h2 class="section-title"><i class="fas fa-book-medical"></i> Patient Education:</h2>
                <div class="education-text">
                    <?php echo nl2br(htmlspecialchars($report_data['patient_education'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="report-footer">
                <p class="disclaimer">
                    <strong><i class="fas fa-exclamation-triangle"></i> Medical Disclaimer:</strong> This report is generated by our AI system and should not be considered as a definitive medical diagnosis. 
                    Please consult with a qualified healthcare professional for proper medical evaluation and treatment.
                </p>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                    <div>
                        <p class="report-date"><i class="fas fa-calendar-check"></i> Generated: <?php echo date('F d, Y - H:i A', strtotime($report['generated_at'])); ?></p>
                    </div>
                    <div class="brand-info" style="text-align: right;">
                        <p style="margin: 0; font-size: 10px; color: #2563eb;"><strong><i class="fas fa-hospital"></i> Medical Report Generation System</strong></p>
                        <p style="margin: 0; font-size: 9px; color: #6b7280;">Advanced AI Healthcare Solutions</p>
                    </div>
                </div>
            </div>
            
            <!-- Brand Footer for PDF -->
            <div class="pdf-brand-footer" style="display: none;">
                <i class="fas fa-hospital"></i> Medical Report Generation System | Advanced AI Healthcare Solutions | www.localhost/medical-reports | © 2025
            </div>
        </div>
    </div>
</body>
</html>