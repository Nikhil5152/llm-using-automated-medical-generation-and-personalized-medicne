<?php
// Error reporting (comment out for production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

require_once 'config.php';
requireLogin();

$conn = getDatabaseConnection();

// Get all symptoms and store them in an array before closing connection
$symptoms_query = "SELECT symptom_id, symptom_name FROM symptoms ORDER BY symptom_name";
$symptoms_result = $conn->query($symptoms_query);
$symptoms = [];
while ($symptom = $symptoms_result->fetch_assoc()) {
    $symptoms[] = $symptom;
}

$conn->close();

// Helper function to restore form data
function getFormValue($field, $default = '') {
    if (isset($_SESSION['form_data']) && isset($_SESSION['form_data'][$field])) {
        return htmlspecialchars($_SESSION['form_data'][$field]);
    }
    return $default;
}

// Helper function to check if checkbox/radio should be selected
function isSelected($field, $value) {
    if (isset($_SESSION['form_data']) && isset($_SESSION['form_data'][$field])) {
        if (is_array($_SESSION['form_data'][$field])) {
            return in_array($value, $_SESSION['form_data'][$field]) ? 'checked' : '';
        }
        return $_SESSION['form_data'][$field] == $value ? 'checked' : '';
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Report Form - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script>
        // Define toggleFollowUpSection early to avoid ReferenceError
        function toggleFollowUpSection() {
            // Use setTimeout to ensure DOM is ready
            setTimeout(function() {
                const followUpRadio = document.querySelector('input[name="report_type"][value="followup"]');
                const followUpSection = document.getElementById('followup-section');
                const previousReportSelect = document.getElementById('previous_report');
                
                if (followUpRadio && followUpRadio.checked) {
                    if (followUpSection) followUpSection.style.display = 'block';
                    if (previousReportSelect) previousReportSelect.required = true;
                } else {
                    if (followUpSection) followUpSection.style.display = 'none';
                    if (previousReportSelect) {
                        previousReportSelect.required = false;
                        previousReportSelect.value = '';
                    }
                    // Clear form when switching back to new report (if function exists)
                    if (typeof clearPatientForm === 'function') {
                        clearPatientForm();
                    }
                }
            }, 10);
        }
    </script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="nav-link" data-testid="dashboard-link">Dashboard</a>
                <a href="report_form.php" class="nav-link active" data-testid="new-report-link">New Report</a>
                <?php if (!isAdmin()): ?>
                <a href="history.php" class="nav-link" data-testid="history-link">History</a>
                <?php endif; ?>
                <span class="nav-user" data-testid="user-name">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </span>
                <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container form-container">
        <div class="form-header">
            <h1 data-testid="form-title">Medical Report Form</h1>
            <p class="form-subtitle">Enter patient information to generate AI-powered medical report</p>
        </div>
        
        <?php 
        // Display errors if any
        if (isset($_SESSION['form_errors']) && !empty($_SESSION['form_errors'])): 
        ?>
        <div class="error-messages" style="background: #fee; border: 1px solid #fcc; color: #c33; padding: 10px; margin: 20px 0; border-radius: 5px;">
            <h4>Please fix the following errors:</h4>
            <ul>
                <?php foreach ($_SESSION['form_errors'] as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php 
        // Clear errors after displaying
        unset($_SESSION['form_errors']);
        endif; 
        ?>
        
        <form action="generate_report.php" method="POST" enctype="multipart/form-data" class="medical-form" data-testid="medical-report-form">
            <div class="form-section">
                <h2 class="section-title">Report Type</h2>
                
                <div class="form-group">
                    <label>
                        <input type="radio" name="report_type" value="new" checked onchange="toggleFollowUpSection()"> 
                        New Report
                    </label>
                    <label style="margin-left: 20px;">
                        <input type="radio" name="report_type" value="followup" onchange="toggleFollowUpSection()"> 
                        Follow-up Report
                    </label>
                </div>
                
                <div id="followup-section" style="display: none;" class="followup-container">
                    <div class="form-group">
                        <label for="previous_report">Select Previous Report *</label>
                        <select id="previous_report" name="previous_report">
                            <option value="">-- Select Previous Report --</option>
                            <?php
                            // Get user's previous reports for follow-up with complete patient and medical data
                            try {
                                $conn = getDatabaseConnection();
                                $prev_reports_query = "
                                    SELECT mr.report_id, mr.generated_at, 
                                           p.name, p.age, p.gender, p.email, p.phone, p.dob, p.description,
                                           mr.patient_id
                                    FROM medical_reports mr 
                                    JOIN patients p ON mr.patient_id = p.patient_id 
                                    WHERE mr.user_id = ? 
                                    ORDER BY mr.generated_at DESC";
                                $stmt = $conn->prepare($prev_reports_query);
                                $stmt->bind_param("i", $_SESSION['user_id']);
                                $stmt->execute();
                                $prev_reports = $stmt->get_result();
                                
                                while ($report = $prev_reports->fetch_assoc()) {
                                // Get symptoms for this report
                                $symptoms_query = "SELECT symptom_id FROM patient_symptoms WHERE patient_id = ?";
                                $stmt2 = $conn->prepare($symptoms_query);
                                $stmt2->bind_param("i", $report['patient_id']);
                                $stmt2->execute();
                                $symptoms_result = $stmt2->get_result();
                                $symptom_ids = [];
                                while ($symptom = $symptoms_result->fetch_assoc()) {
                                    $symptom_ids[] = $symptom['symptom_id'];
                                }
                                $stmt2->close();
                                
                                // Get vital signs for this report
                                $vitals_query = "SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY recorded_at DESC LIMIT 1";
                                $stmt3 = $conn->prepare($vitals_query);
                                $stmt3->bind_param("i", $report['patient_id']);
                                $stmt3->execute();
                                $vitals_result = $stmt3->get_result();
                                $vitals = $vitals_result->fetch_assoc();
                                $stmt3->close();
                                
                                // Get allergies
                                $allergies_query = "SELECT allergen FROM allergies WHERE patient_id = ?";
                                $stmt4 = $conn->prepare($allergies_query);
                                $stmt4->bind_param("i", $report['patient_id']);
                                $stmt4->execute();
                                $allergies_result = $stmt4->get_result();
                                $allergens = [];
                                while ($allergy = $allergies_result->fetch_assoc()) {
                                    $allergens[] = $allergy['allergen'];
                                }
                                $stmt4->close();
                                
                                // Get medications
                                $meds_query = "SELECT medication_name, dosage, frequency FROM medications WHERE patient_id = ?";
                                $stmt5 = $conn->prepare($meds_query);
                                $stmt5->bind_param("i", $report['patient_id']);
                                $stmt5->execute();
                                $meds_result = $stmt5->get_result();
                                $medications = [];
                                while ($med = $meds_result->fetch_assoc()) {
                                    $medications[] = $med['medication_name'] . ' ' . $med['dosage'] . ' ' . $med['frequency'];
                                }
                                $stmt5->close();
                                
                                echo "<option value='{$report['report_id']}' 
                                        data-name='" . htmlspecialchars($report['name']) . "'
                                        data-age='{$report['age']}'
                                        data-gender='" . htmlspecialchars($report['gender']) . "'
                                        data-email='" . htmlspecialchars($report['email']) . "'
                                        data-phone='" . htmlspecialchars($report['phone']) . "'
                                        data-dob='" . htmlspecialchars($report['dob']) . "'
                                        data-description='" . htmlspecialchars($report['description']) . "'
                                        data-symptoms='" . htmlspecialchars(json_encode($symptom_ids)) . "'
                                        data-vitals='" . htmlspecialchars(json_encode($vitals ?: [])) . "'
                                        data-allergies='" . htmlspecialchars(implode(', ', $allergens)) . "'
                                        data-medications='" . htmlspecialchars(implode(', ', $medications)) . "'>
                                        Report #{$report['report_id']} - {$report['name']} ({$report['age']}y) - " . 
                                        date('M d, Y', strtotime($report['generated_at'])) . "
                                      </option>";
                            }
                            $stmt->close();
                            $conn->close();
                        } catch (Exception $e) {
                            error_log("Error loading previous reports: " . $e->getMessage());
                            echo "<option value=''>Error loading reports</option>";
                        }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="followup_reason">Follow-up Reason</label>
                        <textarea id="followup_reason" name="followup_reason" rows="3" 
                                  placeholder="Reason for follow-up (e.g., progress check, new symptoms, medication adjustment...)"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2 class="section-title">Patient Details</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Patient Name *</label>
                        <input type="text" id="name" name="name" required data-testid="patient-name-input" placeholder="Enter full name" value="<?php echo getFormValue('name'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="age">Age *</label>
                        <input type="number" id="age" name="age" required min="1" max="150" data-testid="patient-age-input" placeholder="Age" value="<?php echo getFormValue('age'); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required data-testid="patient-gender-select">
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo getFormValue('gender') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo getFormValue('gender') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo getFormValue('gender') === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" data-testid="patient-dob-input">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" data-testid="patient-email-input" placeholder="patient@example.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" data-testid="patient-phone-input" placeholder="Phone number">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2 class="section-title">Symptoms *</h2>
                <p class="section-description">Select all symptoms the patient is experiencing</p>
                
                <div class="symptoms-grid" data-testid="symptoms-grid">
                    <?php foreach ($symptoms as $symptom): ?>
                    <label class="checkbox-card">
                        <input type="checkbox" name="symptoms[]" value="<?php echo $symptom['symptom_id']; ?>" data-testid="symptom-<?php echo strtolower(str_replace(' ', '-', $symptom['symptom_name'])); ?>">
                        <span class="checkbox-label"><?php echo htmlspecialchars($symptom['symptom_name']); ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-section">
                <h2 class="section-title">Vital Signs</h2>
                <p class="section-description">Record current vital signs (optional but recommended)</p>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="systolic_bp">Blood Pressure</label>
                        <div class="bp-input-group">
                            <input type="number" id="systolic_bp" name="systolic_bp" placeholder="120" min="50" max="300" class="bp-input">
                            <span class="bp-separator">/</span>
                            <input type="number" id="diastolic_bp" name="diastolic_bp" placeholder="80" min="30" max="200" class="bp-input">
                            <span class="bp-unit">mmHg</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="heart_rate">Heart Rate</label>
                        <div class="vital-input-group">
                            <input type="number" id="heart_rate" name="heart_rate" placeholder="72" min="30" max="220">
                            <span class="vital-unit">bpm</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="temperature">Temperature</label>
                        <div class="vital-input-group">
                            <input type="number" id="temperature" name="temperature" placeholder="98.6" step="0.1" min="90" max="115">
                            <span class="vital-unit">°F</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="weight">Weight</label>
                        <div class="vital-input-group">
                            <input type="number" id="weight" name="weight" placeholder="150" step="0.1" min="1" max="1000">
                            <span class="vital-unit">lbs</span>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="oxygen_saturation">Oxygen Saturation</label>
                        <div class="vital-input-group">
                            <input type="number" id="oxygen_saturation" name="oxygen_saturation" placeholder="98" min="50" max="100">
                            <span class="vital-unit">%</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="height">Height</label>
                        <div class="vital-input-group">
                            <input type="number" id="height" name="height" placeholder="68" step="0.1" min="1" max="120">
                            <span class="vital-unit">inches</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2 class="section-title">Allergies & Current Medications</h2>
                
                <div class="form-group">
                    <label for="allergies">Known Allergies</label>
                    <textarea id="allergies" name="allergies" rows="2" placeholder="List any known allergies (medications, food, environmental...)"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="current_medications">Current Medications</label>
                    <textarea id="current_medications" name="current_medications" rows="3" placeholder="List current medications with dosages (e.g., Lisinopril 10mg daily, Metformin 500mg twice daily...)"></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h2 class="section-title">Additional Information</h2>
                
                <div class="form-group">
                    <label for="description">Symptom Description</label>
                    <textarea id="description" name="description" rows="4" data-testid="symptom-description-textarea" placeholder="Describe the symptoms in detail, including duration, severity, and any other relevant information..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="genetics_data">Previous Medical History & Genetic Data</label>
                    <textarea id="genetics_data" name="genetics_data" rows="4" data-testid="genetics-data-textarea" placeholder="Enter any previous medical conditions, genetic data, family history (e.g., BP issue, asthma, diabetes, heart disease...)"></textarea>
                    <small class="form-help">Include any relevant family medical history or genetic conditions</small>
                </div>
                
                <div class="form-group">
                    <label for="attachments">Attachments (Reports, Images, PDFs)</label>
                    <input type="file" id="attachments" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" data-testid="attachments-input">
                    <small class="form-help">You can upload multiple files (Max 10MB per file)</small>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large" data-testid="generate-report-btn">
                    <i class="fas fa-file-medical-alt"></i> Generate Medical Report
                </button>
                <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-secondary" data-testid="cancel-btn">Cancel</a>
            </div>
        </form>
    </div>
    
    <script>
        // Initialize follow-up section on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleFollowUpSection();
        });

        // Auto-populate patient data when previous report is selected
        function populateFromPreviousReport() {
            const previousReportSelect = document.getElementById('previous_report');
            const selectedOption = previousReportSelect.options[previousReportSelect.selectedIndex];
            
            if (selectedOption && selectedOption.value) {
                // Populate patient details from data attributes
                document.querySelector('input[name="name"]').value = selectedOption.dataset.name || '';
                document.querySelector('input[name="age"]').value = selectedOption.dataset.age || '';
                document.querySelector('select[name="gender"]').value = selectedOption.dataset.gender || '';
                document.querySelector('input[name="email"]').value = selectedOption.dataset.email || '';
                document.querySelector('input[name="phone"]').value = selectedOption.dataset.phone || '';
                document.querySelector('input[name="dob"]').value = selectedOption.dataset.dob || '';
                document.querySelector('textarea[name="description"]').value = selectedOption.dataset.description || '';
                
                // Populate symptoms checkboxes
                if (selectedOption.dataset.symptoms) {
                    try {
                        const symptomIds = JSON.parse(selectedOption.dataset.symptoms);
                        // First uncheck all symptoms
                        document.querySelectorAll('input[name="symptoms[]"]').forEach(checkbox => {
                            checkbox.checked = false;
                        });
                        // Then check the ones from previous report
                        symptomIds.forEach(symptomId => {
                            const checkbox = document.querySelector(`input[name="symptoms[]"][value="${symptomId}"]`);
                            if (checkbox) {
                                checkbox.checked = true;
                            }
                        });
                    } catch (e) {
                        console.log('Could not parse symptoms data');
                    }
                }
                
                // Populate vital signs
                if (selectedOption.dataset.vitals) {
                    try {
                        const vitals = JSON.parse(selectedOption.dataset.vitals);
                        if (vitals.systolic_bp) {
                            const systolicInput = document.querySelector('input[name="systolic_bp"]');
                            if (systolicInput) systolicInput.value = vitals.systolic_bp;
                        }
                        if (vitals.diastolic_bp) {
                            const diastolicInput = document.querySelector('input[name="diastolic_bp"]');
                            if (diastolicInput) diastolicInput.value = vitals.diastolic_bp;
                        }
                        if (vitals.heart_rate) {
                            const heartRateInput = document.querySelector('input[name="heart_rate"]');
                            if (heartRateInput) heartRateInput.value = vitals.heart_rate;
                        }
                        if (vitals.temperature) {
                            const tempInput = document.querySelector('input[name="temperature"]');
                            if (tempInput) tempInput.value = vitals.temperature;
                        }
                        if (vitals.weight) {
                            const weightInput = document.querySelector('input[name="weight"]');
                            if (weightInput) weightInput.value = vitals.weight;
                        }
                        if (vitals.height) {
                            const heightInput = document.querySelector('input[name="height"]');
                            if (heightInput) heightInput.value = vitals.height;
                        }
                        if (vitals.oxygen_saturation) {
                            const oxygenInput = document.querySelector('input[name="oxygen_saturation"]');
                            if (oxygenInput) oxygenInput.value = vitals.oxygen_saturation;
                        }
                    } catch (e) {
                        console.log('Could not parse vitals data');
                    }
                }
                
                // Populate allergies
                if (selectedOption.dataset.allergies) {
                    const allergiesField = document.querySelector('textarea[name="allergies"]');
                    if (allergiesField) allergiesField.value = selectedOption.dataset.allergies;
                }
                
                // Populate medications
                if (selectedOption.dataset.medications) {
                    const medicationsField = document.querySelector('textarea[name="current_medications"]');
                    if (medicationsField) medicationsField.value = selectedOption.dataset.medications;
                }
                
                // Show success message
                showPopulationMessage('✅ All patient data automatically filled from previous report!');
            } else {
                // Clear form if no report selected
                clearPatientForm();
            }
        }

        // Clear patient form fields
        function clearPatientForm() {
            // Helper function to safely clear input
            const clearInput = (selector) => {
                const element = document.querySelector(selector);
                if (element) element.value = '';
            };
            
            clearInput('input[name="name"]');
            clearInput('input[name="age"]');
            clearInput('select[name="gender"]');
            clearInput('input[name="email"]');
            clearInput('input[name="phone"]');
            clearInput('input[name="dob"]');
            clearInput('textarea[name="description"]');
            
            // Clear symptoms
            document.querySelectorAll('input[name="symptoms[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            
            // Clear vital signs
            clearInput('input[name="systolic_bp"]');
            clearInput('input[name="diastolic_bp"]');
            clearInput('input[name="heart_rate"]');
            clearInput('input[name="temperature"]');
            clearInput('input[name="weight"]');
            clearInput('input[name="height"]');
            clearInput('input[name="oxygen_saturation"]');
            
            // Clear allergies and medications (textareas)
            clearInput('textarea[name="allergies"]');
            clearInput('textarea[name="current_medications"]');
        }

        // Show population success message
        function showPopulationMessage(message) {
            // Create and show temporary message
            const messageDiv = document.createElement('div');
            messageDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #10b981;
                color: white;
                padding: 12px 20px;
                border-radius: 6px;
                font-weight: 500;
                z-index: 1000;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            messageDiv.textContent = message;
            document.body.appendChild(messageDiv);
            
            // Remove after 3 seconds
            setTimeout(() => {
                document.body.removeChild(messageDiv);
            }, 3000);
        }

        // Add event listener for previous report selection
        document.addEventListener('DOMContentLoaded', function() {
            const previousReportSelect = document.getElementById('previous_report');
            if (previousReportSelect) {
                previousReportSelect.addEventListener('change', populateFromPreviousReport);
            }
        });
        
        // Form validation and processing indicator
        document.querySelector('.medical-form').addEventListener('submit', function(e) {
            const symptoms = document.querySelectorAll('input[name="symptoms[]"]:checked');
            const isFollowUp = document.querySelector('input[name="report_type"][value="followup"]').checked;
            const previousReport = document.getElementById('previous_report').value;
            
            if (symptoms.length === 0) {
                e.preventDefault();
                alert('Please select at least one symptom');
                return false;
            }
            
            if (isFollowUp && !previousReport) {
                e.preventDefault();
                alert('Please select a previous report for follow-up');
                return false;
            }

            // Show processing indicator
            showProcessingIndicator();
        });

        function showProcessingIndicator() {
            // Disable the submit button
            const submitBtn = document.querySelector('[data-testid="generate-report-btn"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="processing-spinner"></div> Analyzing Patient Data...';
            
            // Create and show processing overlay
            const overlay = document.createElement('div');
            overlay.className = 'processing-overlay';
            overlay.innerHTML = `
                <div class="processing-modal">
                    <div class="processing-content">
                        <div class="ai-processing-spinner"></div>
                        <h3>AI Medical Analysis in Progress</h3>
                        <p>Our advanced AI is analyzing the patient's symptoms, vital signs, and medical history to generate a comprehensive medical report with personalized prescriptions and recommendations.</p>
                        <div class="processing-steps">
                            <div class="step active">📊 Processing patient data...</div>
                            <div class="step">🧠 AI analysis in progress...</div>
                            <div class="step">💊 Generating prescriptions...</div>
                            <div class="step">📋 Creating comprehensive report...</div>
                        </div>
                        <p class="processing-note"><strong>Please wait...</strong> This may take 30-60 seconds for accurate analysis.</p>
                    </div>
                </div>
            `;
            
            document.body.appendChild(overlay);
            
            // Animate steps
            let currentStep = 0;
            const steps = document.querySelectorAll('.processing-steps .step');
            
            const stepInterval = setInterval(() => {
                if (currentStep < steps.length - 1) {
                    steps[currentStep].classList.remove('active');
                    currentStep++;
                    steps[currentStep].classList.add('active');
                } else {
                    // Reset to first step to show continuous processing
                    steps[currentStep].classList.remove('active');
                    currentStep = 0;
                    steps[currentStep].classList.add('active');
                }
            }, 3000);
            
            // Store interval ID to clear it later if needed
            window.processingInterval = stepInterval;
        }
    </script>
</body>
</html>
<?php
// Clear form data after displaying the form
if (isset($_SESSION['form_data'])) {
    unset($_SESSION['form_data']);
}
?>