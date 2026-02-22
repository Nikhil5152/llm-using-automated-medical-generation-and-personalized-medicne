<?php
// Enable error display for local development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';
requireLogin();

// Prevent caching
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: report_form.php');
    exit();
}

// Initialize error array for better error handling
$errors = [];

try {
    $conn = getDatabaseConnection();
    // Note: InfinityFree doesn't support transactions on free tier
} catch (Exception $e) {
    error_log("Medical Report System: Database connection failed - " . $e->getMessage());
    $_SESSION['form_errors'] = ["Database connection error: " . $e->getMessage()];
    $_SESSION['form_data'] = $_POST;
    header('Location: report_form.php');
    exit();
}

// Get form data
$name = sanitizeInput($_POST['name']);
$age = intval($_POST['age']);
$gender = sanitizeInput($_POST['gender']);
$email = sanitizeInput($_POST['email']);
$phone = sanitizeInput($_POST['phone']);
$dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
$description = sanitizeInput($_POST['description']);
$genetics_data = isset($_POST['genetics_data']) ? sanitizeInput($_POST['genetics_data']) : '';
$symptoms = isset($_POST['symptoms']) ? $_POST['symptoms'] : [];

// Get vital signs data
$systolic_bp = !empty($_POST['systolic_bp']) ? intval($_POST['systolic_bp']) : null;
$diastolic_bp = !empty($_POST['diastolic_bp']) ? intval($_POST['diastolic_bp']) : null;
$heart_rate = !empty($_POST['heart_rate']) ? intval($_POST['heart_rate']) : null;
$temperature = !empty($_POST['temperature']) ? floatval($_POST['temperature']) : null;
$weight = !empty($_POST['weight']) ? floatval($_POST['weight']) : null;
$height = !empty($_POST['height']) ? floatval($_POST['height']) : null;
$oxygen_saturation = !empty($_POST['oxygen_saturation']) ? intval($_POST['oxygen_saturation']) : null;

// Get allergy and medication data
$allergies = isset($_POST['allergies']) ? sanitizeInput($_POST['allergies']) : '';
$current_medications = isset($_POST['current_medications']) ? sanitizeInput($_POST['current_medications']) : '';

// Handle follow-up report data
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : 'new';
$is_follow_up = ($report_type === 'followup');
$follow_up_to = null;
$followup_reason = null;

if ($is_follow_up) {
    $follow_up_to = !empty($_POST['previous_report']) ? intval($_POST['previous_report']) : null;
    $followup_reason = sanitizeInput($_POST['followup_reason']);
    
    if (empty($follow_up_to)) {
        $errors[] = "Previous report must be selected for follow-up reports";
    }
}

// Validate required fields
if (empty($name) || empty($age) || empty($gender) || empty($symptoms)) {
    $errors[] = "Missing required fields: name, age, gender, and symptoms are required";
}

// Check for errors before proceeding
if (!empty($errors)) {
    $conn->close();
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: report_form.php');
    exit();
}

// Insert patient
$stmt = $conn->prepare("INSERT INTO patients (user_id, name, age, gender, email, phone, dob, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isisssss", $_SESSION['user_id'], $name, $age, $gender, $email, $phone, $dob, $description);
if (!$stmt->execute()) {
    $errors[] = "Failed to save patient information: " . $stmt->error;
    $conn->close();
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: report_form.php');
    exit();
}
$patient_id = $conn->insert_id;
$stmt->close();

// Insert vital signs if provided
if ($systolic_bp || $diastolic_bp || $heart_rate || $temperature || $weight || $height || $oxygen_saturation) {
    $stmt = $conn->prepare("INSERT INTO vital_signs (patient_id, systolic_bp, diastolic_bp, heart_rate, temperature, weight, height, oxygen_saturation, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiididdii", $patient_id, $systolic_bp, $diastolic_bp, $heart_rate, $temperature, $weight, $height, $oxygen_saturation, $_SESSION['user_id']);
    $stmt->execute();
    $vital_signs_id = $conn->insert_id;
    $stmt->close();
}

// Insert allergies if provided
if (!empty($allergies)) {
    $allergy_list = array_map('trim', explode(',', $allergies));
    foreach ($allergy_list as $allergy) {
        if (!empty($allergy)) {
            $stmt = $conn->prepare("INSERT INTO allergies (patient_id, allergen) VALUES (?, ?)");
            $stmt->bind_param("is", $patient_id, $allergy);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Insert current medications if provided
if (!empty($current_medications)) {
    $medication_list = array_map('trim', explode(',', $current_medications));
    foreach ($medication_list as $medication) {
        if (!empty($medication)) {
            $stmt = $conn->prepare("INSERT INTO medications (patient_id, medication_name) VALUES (?, ?)");
            $stmt->bind_param("is", $patient_id, $medication);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Insert symptoms
foreach ($symptoms as $symptom_id) {
    $stmt = $conn->prepare("INSERT INTO patient_symptoms (patient_id, symptom_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $patient_id, $symptom_id);
    $stmt->execute();
    $stmt->close();
}

// Insert genetics data if provided
if (!empty($genetics_data)) {
    $genetics_items = explode(',', $genetics_data);
    foreach ($genetics_items as $item) {
        $item = trim($item);
        if (!empty($item)) {
            $stmt = $conn->prepare("INSERT INTO genetics_data (patient_id, data_type, details) VALUES (?, ?, ?)");
            $data_type = $item;
            $stmt->bind_param("iss", $patient_id, $data_type, $item);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Handle file uploads
if (!empty($_FILES['attachments']['name'][0])) {
    $upload_dir = UPLOAD_DIR . $patient_id . '/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    for ($i = 0; $i < count($_FILES['attachments']['name']); $i++) {
        if ($_FILES['attachments']['error'][$i] === 0) {
            $file_name = basename($_FILES['attachments']['name'][$i]);
            $file_tmp = $_FILES['attachments']['tmp_name'][$i];
            $file_size = $_FILES['attachments']['size'][$i];
            $file_type = $_FILES['attachments']['type'][$i];
            $file_path = $upload_dir . $file_name;
            
            if ($file_size <= 10485760) { // 10MB limit
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $stmt = $conn->prepare("INSERT INTO attachments (patient_id, file_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("isssi", $patient_id, $file_name, $file_path, $file_type, $file_size);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }
    }
}

// Get symptom names for LLM
$symptom_names = [];
$stmt = $conn->prepare("
    SELECT s.symptom_name 
    FROM symptoms s 
    JOIN patient_symptoms ps ON s.symptom_id = ps.symptom_id 
    WHERE ps.patient_id = ?
");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $symptom_names[] = $row['symptom_name'];
}
$stmt->close();

// Get vital signs for context
$vital_signs_context = "";
if ($systolic_bp || $diastolic_bp || $heart_rate || $temperature || $weight || $height || $oxygen_saturation) {
    $vital_signs_context .= "\nVital Signs:\n";
    if ($systolic_bp && $diastolic_bp) {
        $vital_signs_context .= "- Blood Pressure: $systolic_bp/$diastolic_bp mmHg\n";
    }
    if ($heart_rate) $vital_signs_context .= "- Heart Rate: $heart_rate bpm\n";
    if ($temperature) $vital_signs_context .= "- Temperature: $temperature°F\n";
    if ($weight) $vital_signs_context .= "- Weight: $weight lbs\n";
    if ($height) $vital_signs_context .= "- Height: $height inches\n";
    if ($oxygen_saturation) $vital_signs_context .= "- Oxygen Saturation: $oxygen_saturation%\n";
}

// Get allergies for context
$allergies_context = "";
if (!empty($allergies)) {
    $allergies_list = explode(',', $allergies);
    $allergies_context .= "\nKnown Allergies:\n";
    foreach ($allergies_list as $allergy) {
        $allergy = trim($allergy);
        if (!empty($allergy)) {
            $allergies_context .= "- $allergy\n";
        }
    }
}

// Get current medications for context
$medications_context = "";
if (!empty($current_medications)) {
    $medications_list = explode(',', $current_medications);
    $medications_context .= "\nCurrent Medications:\n";
    foreach ($medications_list as $medication) {
        $medication = trim($medication);
        if (!empty($medication)) {
            $medications_context .= "- $medication\n";
        }
    }
}

// Prepare comprehensive LLM prompt
$symptoms_text = implode(', ', $symptom_names);
$llm_prompt = "You are an AI medical assistant helping to generate a medical report template. Based on the patient information provided, create a comprehensive medical analysis for educational purposes.\n\n";
$llm_prompt .= "PATIENT INFORMATION:\n";
$llm_prompt .= "Name: $name\n";
$llm_prompt .= "Age: $age years\n";
$llm_prompt .= "Gender: $gender\n";
$llm_prompt .= "Symptoms: $symptoms_text\n";
if (!empty($description)) {
    $llm_prompt .= "Description: $description\n";
}
$llm_prompt .= $vital_signs_context;
$llm_prompt .= $allergies_context;
$llm_prompt .= $medications_context;
if (!empty($genetics_data)) {
    $llm_prompt .= "Medical History: $genetics_data\n";
}

// Add follow-up context if this is a follow-up visit
if ($is_follow_up && !empty($followup_reason)) {
    $llm_prompt .= "\n*** IMPORTANT FOLLOW-UP VISIT ***\n";
    $llm_prompt .= "This is a follow-up visit. The patient's CURRENT STATUS and reason for follow-up:\n";
    $llm_prompt .= "Follow-up Reason: $followup_reason\n";
    $llm_prompt .= "CRITICAL: Focus your analysis on the CURRENT status described in the follow-up reason above, not just the historical symptoms. If the patient reports improvement or resolution of symptoms, reflect this in your assessment.\n\n";
}

$llm_prompt .= "\nCreate a medical report template with:\n\n";
if ($is_follow_up) {
    $llm_prompt .= "1. Clinical Assessment: Analysis based on CURRENT status from follow-up reason and any ongoing symptoms\n";
} else {
    $llm_prompt .= "1. Clinical Assessment: Analysis based on symptoms and vital signs\n";
}
$llm_prompt .= "2. Possible Conditions: Most likely conditions with confidence percentages\n";
$llm_prompt .= "3. Recommended Tests: Diagnostic tests that would be appropriate\n";
if ($is_follow_up) {
    $llm_prompt .= "4. Treatment Options: Adjust medications based on CURRENT status - if improved, reduce/discontinue; if worse, intensify treatment\n";
} else {
    $llm_prompt .= "4. Treatment Options: Medications with dosages for these symptoms\n";
}
$llm_prompt .= "5. Self-Care: Home remedies and care instructions\n";
$llm_prompt .= "6. Lifestyle: Diet and lifestyle recommendations\n";
$llm_prompt .= "7. Follow-up: When to seek further medical care\n";
$llm_prompt .= "8. Education: Patient information about the condition\n\n";

$llm_prompt .= "Respond in JSON format:\n";
$llm_prompt .= "{\n";
if ($is_follow_up) {
    $llm_prompt .= '  "clinical_assessment": "Based on the follow-up visit and current status, the patient...",'."\n";
} else {
    $llm_prompt .= '  "clinical_assessment": "Based on the symptoms of [symptoms], the patient presents with...",'."\n";
}
$llm_prompt .= '  "differential_diagnosis": ['."\n";
$llm_prompt .= '    {"condition": "Most likely condition", "confidence": 0.7, "reasoning": "Why this fits the symptoms"},'."\n";
$llm_prompt .= '    {"condition": "Alternative condition", "confidence": 0.2, "reasoning": "Secondary possibility"},'."\n";
$llm_prompt .= '    {"condition": "Other possibility", "confidence": 0.1, "reasoning": "Less likely option"}'."\n";
$llm_prompt .= '  ],'."\n";
$llm_prompt .= '  "diagnostic_tests": ["Blood work", "Physical examination", "Other relevant tests"],'."\n";
$llm_prompt .= '  "prescription_medications": ['."\n";
if ($is_follow_up) {
    $llm_prompt .= '    {"medication": "Adjusted treatment based on progress", "dosage": "Modified dose", "frequency": "Adjusted frequency", "duration": "Updated duration", "purpose": "Continue/discontinue/modify based on current status"}'."\n";
} else {
    $llm_prompt .= '    {"medication": "Common treatment", "dosage": "Standard dose", "frequency": "How often", "duration": "How long", "purpose": "Why prescribed"},'."\n";
    $llm_prompt .= '    {"medication": "Alternative treatment", "dosage": "Dose", "frequency": "Frequency", "duration": "Duration", "purpose": "Purpose"}'."\n";
}
$llm_prompt .= '  ],'."\n";
$llm_prompt .= '  "home_remedies": ["Rest and hydration", "Other self-care measures", "Symptom monitoring"],'."\n";
$llm_prompt .= '  "lifestyle_recommendations": ["Dietary advice", "Activity recommendations", "Prevention tips"],'."\n";
$llm_prompt .= '  "follow_up_care": "Return if symptoms worsen or persist beyond X days",'."\n";
$llm_prompt .= '  "patient_education": "Information about the condition and what to expect"'."\n";
$llm_prompt .= "}";

// Call OpenRouter API using free model
$llm_response = callOpenRouterAPI($llm_prompt);

if ($llm_response === false) {
    // Fallback if all free models fail - generate personalized content based on symptoms
    error_log("All OpenRouter free models failed for patient: $name with symptoms: $symptoms_text");
    
    // Generate more personalized fallback based on symptoms
    $personalized_assessment = "Patient $name (age $age, $gender) presents with $symptoms_text.";
    if (!empty($description)) {
        $personalized_assessment .= " " . substr($description, 0, 100) . "...";
    }
    $personalized_assessment .= " Based on the reported symptoms, a comprehensive medical evaluation is suggested. The following is a generated analysis for educational purposes.";
    
    // Basic medication recommendations based on common symptoms
    $basic_medications = [];
    
    // Pain management (Back Pain, Body Ache, Chest Pain, Cramps, Headache)
    if (in_array('Back Pain', $symptom_names) || in_array('Body Ache', $symptom_names) || in_array('Chest Pain', $symptom_names) || in_array('Cramps', $symptom_names) || in_array('Headache', $symptom_names)) {
        $basic_medications[] = ['medication' => 'Ibuprofen', 'dosage' => '400mg', 'frequency' => 'Every 6-8 hours with food', 'duration' => '3-5 days', 'purpose' => 'Pain and inflammation relief'];
        $basic_medications[] = ['medication' => 'Acetaminophen', 'dosage' => '500mg', 'frequency' => 'Every 6 hours', 'duration' => 'As needed', 'purpose' => 'Pain relief'];
    }
    
    // Respiratory (Cough, Cold)
    if (in_array('Cough', $symptom_names) || in_array('Cold', $symptom_names)) {
        $basic_medications[] = ['medication' => 'Dextromethorphan', 'dosage' => '10ml', 'frequency' => 'Every 4-6 hours', 'duration' => 'While coughing persists', 'purpose' => 'Cough suppressant'];
        $basic_medications[] = ['medication' => 'Guaifenesin', 'dosage' => '200-400mg', 'frequency' => 'Every 4 hours', 'duration' => 'As needed', 'purpose' => 'Expectorant'];
    }
    
    // Fever
    if (in_array('Fever', $symptom_names)) {
        $has_acetaminophen = false;
        foreach ($basic_medications as $med) {
            if ($med['medication'] === 'Acetaminophen') {
                $has_acetaminophen = true;
                break;
            }
        }
        if (!$has_acetaminophen) {
             $basic_medications[] = ['medication' => 'Acetaminophen', 'dosage' => '500mg', 'frequency' => 'Every 6 hours', 'duration' => '3-5 days', 'purpose' => 'Fever reduction'];
        }
    }
    
    // Nausea/Vomiting
    if (in_array('Nausea', $symptom_names) || in_array('Vomiting', $symptom_names)) {
        $basic_medications[] = ['medication' => 'Ondansetron', 'dosage' => '4mg', 'frequency' => 'Every 8 hours', 'duration' => '2-3 days', 'purpose' => 'Nausea control'];
    }
    
    // Fatigue (General advice, usually no meds unless specific cause)
    if (in_array('Fatigue', $symptom_names)) {
        $basic_medications[] = ['medication' => 'Multivitamin', 'dosage' => '1 tablet', 'frequency' => 'Daily', 'duration' => 'Ongoing', 'purpose' => 'Nutritional support'];
    }

    if (empty($basic_medications)) {
        $basic_medications[] = ['medication' => 'Symptomatic treatment as appropriate', 'dosage' => 'As directed by healthcare provider', 'frequency' => 'As needed', 'duration' => 'As prescribed', 'purpose' => 'Symptom management'];
    }
    
    $llm_data = [
        'clinical_assessment' => $personalized_assessment,
        'differential_diagnosis' => [
            ['condition' => 'Viral Upper Respiratory Infection', 'confidence' => 0.45, 'reasoning' => 'Consistent with cough, cold, and fatigue symptoms'],
            ['condition' => 'Musculoskeletal Strain', 'confidence' => 0.35, 'reasoning' => 'Consistent with back pain, body aches, and cramps'],
            ['condition' => 'Influenza-like Illness', 'confidence' => 0.20, 'reasoning' => 'Combination of systemic symptoms and respiratory issues']
        ],
        'diagnostic_tests' => ['Complete Blood Count (CBC)', 'Chest X-ray (if chest pain/cough persists)', 'Physical Examination', 'Vital Signs Assessment'],
        'prescription_medications' => $basic_medications,
        'home_remedies' => ['Rest and hydration', 'Warm compresses for muscle pain', 'Steam inhalation for respiratory symptoms', 'Gentle stretching'],
        'lifestyle_recommendations' => ['Avoid strenuous activity', 'Maintain good posture', 'Ensure adequate sleep', 'Stay hydrated'],
        'follow_up_care' => 'Schedule follow-up appointment if symptoms persist beyond 5-7 days or if chest pain worsens.',
        'patient_education' => 'Viral infections often resolve on their own. Musculoskeletal pain may require rest and gentle movement. Seek immediate care for severe chest pain or difficulty breathing.'
    ];
} else {
    // Clean the response - remove markdown formatting and extra characters
    $cleaned_response = $llm_response;
    
    // Remove markdown code blocks
    $cleaned_response = preg_replace('/```json\s*/', '', $cleaned_response);
    $cleaned_response = preg_replace('/```\s*$/', '', $cleaned_response);
    
    // Remove extra whitespace and HTML entities
    $cleaned_response = trim($cleaned_response);
    $cleaned_response = html_entity_decode($cleaned_response);
    
    // Try to find JSON content between { and }
    if (preg_match('/\{.*\}/s', $cleaned_response, $matches)) {
        $json_content = $matches[0];
    } else {
        $json_content = $cleaned_response;
    }
    
    $llm_data = json_decode($json_content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Log JSON parsing error with more details
        error_log("JSON parsing failed. Error: " . json_last_error_msg() . ". Raw response: " . substr($llm_response, 0, 500));
        error_log("Cleaned response: " . substr($json_content, 0, 500));
        
        // Try to extract content manually if it looks like it contains JSON structure
        if (strpos($llm_response, 'clinical_assessment') !== false) {
            // Extract clinical assessment manually
            if (preg_match('/"clinical_assessment":\s*"([^"]+)"/', $llm_response, $matches)) {
                $clinical_assessment = $matches[1];
            } else {
                $clinical_assessment = "AI response received but could not be parsed properly. Please consult healthcare provider.";
            }
            
            $llm_data = [
                'clinical_assessment' => $clinical_assessment,
                'differential_diagnosis' => [
                    ['condition' => 'Primary assessment needed', 'confidence' => 0.8, 'reasoning' => 'Based on reported symptoms'],
                    ['condition' => 'Secondary evaluation', 'confidence' => 0.15, 'reasoning' => 'Alternative consideration'],
                    ['condition' => 'Additional workup', 'confidence' => 0.05, 'reasoning' => 'Further investigation required']
                ],
                'diagnostic_tests' => ['Clinical evaluation', 'Appropriate diagnostic testing', 'Follow-up assessment'],
                'prescription_medications' => [
                    ['medication' => 'Symptomatic treatment', 'dosage' => 'As appropriate', 'frequency' => 'As directed', 'duration' => 'As needed', 'purpose' => 'Symptom management']
                ],
                'home_remedies' => ['Rest and hydration', 'Monitor symptoms', 'Seek care if worsening'],
                'lifestyle_recommendations' => ['Maintain healthy habits', 'Follow medical advice', 'Regular follow-up'],
                'follow_up_care' => 'Return for evaluation if symptoms persist or worsen',
                'patient_education' => 'Consult healthcare provider for proper evaluation and treatment'
            ];
        } else {
            // Complete fallback - use the same robust logic as when API fails completely
            
            // Generate more personalized fallback based on symptoms
            $personalized_assessment = "Patient $name (age $age, $gender) presents with $symptoms_text.";
            if (!empty($description)) {
                $personalized_assessment .= " " . substr($description, 0, 100) . "...";
            }
            $personalized_assessment .= " Based on the reported symptoms, a comprehensive medical evaluation is suggested. The following is a generated analysis for educational purposes.";
            
            // Basic medication recommendations based on common symptoms
            $basic_medications = [];
            
            // Pain management (Back Pain, Body Ache, Chest Pain, Cramps, Headache)
            if (in_array('Back Pain', $symptom_names) || in_array('Body Ache', $symptom_names) || in_array('Chest Pain', $symptom_names) || in_array('Cramps', $symptom_names) || in_array('Headache', $symptom_names)) {
                $basic_medications[] = ['medication' => 'Ibuprofen', 'dosage' => '400mg', 'frequency' => 'Every 6-8 hours with food', 'duration' => '3-5 days', 'purpose' => 'Pain and inflammation relief'];
                $basic_medications[] = ['medication' => 'Acetaminophen', 'dosage' => '500mg', 'frequency' => 'Every 6 hours', 'duration' => 'As needed', 'purpose' => 'Pain relief'];
            }
            
            // Respiratory (Cough, Cold)
            if (in_array('Cough', $symptom_names) || in_array('Cold', $symptom_names)) {
                $basic_medications[] = ['medication' => 'Dextromethorphan', 'dosage' => '10ml', 'frequency' => 'Every 4-6 hours', 'duration' => 'While coughing persists', 'purpose' => 'Cough suppressant'];
                $basic_medications[] = ['medication' => 'Guaifenesin', 'dosage' => '200-400mg', 'frequency' => 'Every 4 hours', 'duration' => 'As needed', 'purpose' => 'Expectorant'];
            }
            
            // Fever
            if (in_array('Fever', $symptom_names)) {
                $has_acetaminophen = false;
                foreach ($basic_medications as $med) {
                    if ($med['medication'] === 'Acetaminophen') {
                        $has_acetaminophen = true;
                        break;
                    }
                }
                if (!$has_acetaminophen) {
                     $basic_medications[] = ['medication' => 'Acetaminophen', 'dosage' => '500mg', 'frequency' => 'Every 6 hours', 'duration' => '3-5 days', 'purpose' => 'Fever reduction'];
                }
            }
            
            // Nausea/Vomiting
            if (in_array('Nausea', $symptom_names) || in_array('Vomiting', $symptom_names)) {
                $basic_medications[] = ['medication' => 'Ondansetron', 'dosage' => '4mg', 'frequency' => 'Every 8 hours', 'duration' => '2-3 days', 'purpose' => 'Nausea control'];
            }
            
            // Fatigue (General advice, usually no meds unless specific cause)
            if (in_array('Fatigue', $symptom_names)) {
                $basic_medications[] = ['medication' => 'Multivitamin', 'dosage' => '1 tablet', 'frequency' => 'Daily', 'duration' => 'Ongoing', 'purpose' => 'Nutritional support'];
            }

            if (empty($basic_medications)) {
                $basic_medications[] = ['medication' => 'Symptomatic treatment as appropriate', 'dosage' => 'As directed by healthcare provider', 'frequency' => 'As needed', 'duration' => 'As prescribed', 'purpose' => 'Symptom management'];
            }
            
            $llm_data = [
                'clinical_assessment' => $personalized_assessment,
                'differential_diagnosis' => [
                    ['condition' => 'Viral Upper Respiratory Infection', 'confidence' => 0.45, 'reasoning' => 'Consistent with cough, cold, and fatigue symptoms'],
                    ['condition' => 'Musculoskeletal Strain', 'confidence' => 0.35, 'reasoning' => 'Consistent with back pain, body aches, and cramps'],
                    ['condition' => 'Influenza-like Illness', 'confidence' => 0.20, 'reasoning' => 'Combination of systemic symptoms and respiratory issues']
                ],
                'diagnostic_tests' => ['Complete Blood Count (CBC)', 'Chest X-ray (if chest pain/cough persists)', 'Physical Examination', 'Vital Signs Assessment'],
                'prescription_medications' => $basic_medications,
                'home_remedies' => ['Rest and hydration', 'Warm compresses for muscle pain', 'Steam inhalation for respiratory symptoms', 'Gentle stretching'],
                'lifestyle_recommendations' => ['Avoid strenuous activity', 'Maintain good posture', 'Ensure adequate sleep', 'Stay hydrated'],
                'follow_up_care' => 'Schedule follow-up appointment if symptoms persist beyond 5-7 days or if chest pain worsens.',
                'patient_education' => 'Viral infections often resolve on their own. Musculoskeletal pain may require rest and gentle movement. Seek immediate care for severe chest pain or difficulty breathing.'
            ];
        }
    }
}

// Save report to database
$summary = isset($llm_data['clinical_assessment']) ? $llm_data['clinical_assessment'] : (isset($llm_data['summary']) ? $llm_data['summary'] : 'Clinical assessment pending');
$possible_conditions = json_encode(isset($llm_data['differential_diagnosis']) ? $llm_data['differential_diagnosis'] : (isset($llm_data['possible_conditions']) ? $llm_data['possible_conditions'] : []));
// Handle recommended tests - ensure we flatten any nested arrays
$recommended_tests = '';
if (isset($llm_data['diagnostic_tests']) && is_array($llm_data['diagnostic_tests'])) {
    $tests_array = [];
    foreach ($llm_data['diagnostic_tests'] as $test) {
        if (is_array($test)) {
            $tests_array[] = implode(' - ', $test);
        } else {
            $tests_array[] = $test;
        }
    }
    $recommended_tests = implode('; ', $tests_array);
} elseif (isset($llm_data['recommended_tests']) && is_array($llm_data['recommended_tests'])) {
    $tests_array = [];
    foreach ($llm_data['recommended_tests'] as $test) {
        if (is_array($test)) {
            $tests_array[] = implode(' - ', $test);
        } else {
            $tests_array[] = $test;
        }
    }
    $recommended_tests = implode('; ', $tests_array);
}
$recommended_medications = '';
if (isset($llm_data['prescription_medications']) && is_array($llm_data['prescription_medications'])) {
    $med_strings = [];
    foreach ($llm_data['prescription_medications'] as $med) {
        if (is_array($med)) {
            $medication = isset($med['medication']) ? $med['medication'] : 'Unknown medication';
            $dosage = isset($med['dosage']) ? $med['dosage'] : '';
            $frequency = isset($med['frequency']) ? $med['frequency'] : '';
            $duration = isset($med['duration']) ? $med['duration'] : '';
            $purpose = isset($med['purpose']) ? $med['purpose'] : '';
            $med_strings[] = $medication . ' ' . $dosage . ' - ' . $frequency . ' for ' . $duration . ' (' . $purpose . ')';
        } else {
            $med_strings[] = (string)$med;
        }
    }
    $recommended_medications = implode('; ', $med_strings);
} elseif (isset($llm_data['recommended_medications']) && is_array($llm_data['recommended_medications'])) {
    $recommended_medications = implode('; ', $llm_data['recommended_medications']);
}
$report_data = json_encode($llm_data);

try {
    $stmt = $conn->prepare("INSERT INTO medical_reports (patient_id, user_id, report_data, summary, possible_conditions, recommended_tests, recommended_medications, is_follow_up, follow_up_to, follow_up_reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssssiis", $patient_id, $_SESSION['user_id'], $report_data, $summary, $possible_conditions, $recommended_tests, $recommended_medications, $is_follow_up, $follow_up_to, $followup_reason);
    if ($stmt->execute()) {
    $report_id = $conn->insert_id;
    $stmt->close();
    
    // Close connection
    $conn->close();
    
    // Clear any form errors and data from session
    unset($_SESSION['form_errors']);
    unset($_SESSION['form_data']);
    
    // Log successful report generation
    error_log("Medical Report System: Successfully generated report ID $report_id for user " . $_SESSION['user_id'] . " (" . $_SESSION['full_name'] . ")");
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Redirect to view report
    header("Location: view_report.php?id=$report_id");
    exit();
} else {
    // Save failed
    $stmt->close();
    $conn->close();
    
    $_SESSION['form_errors'] = ["Failed to save medical report. Please try again."];
    $_SESSION['form_data'] = $_POST;
    header('Location: report_form.php');
    exit();
}
} catch (Exception $e) {
    // Handle any exception
    if (isset($conn)) {
        $conn->close();
    }
    
    error_log("Medical Report System: Critical error during report generation - " . $e->getMessage());
    $_SESSION['form_errors'] = ["A system error occurred while generating the report. Please try again."];
    $_SESSION['form_data'] = $_POST;
    header('Location: report_form.php');
    exit();
}

// Function to call OpenRouter API with free model fallback
function callOpenRouterAPI($prompt) {
    // List of free models to try in order (updated list)
    $free_models = [
        'meta-llama/llama-3.2-3b-instruct:free',
        'microsoft/phi-3-mini-128k-instruct:free',
        'qwen/qwen-2.5-7b-instruct:free',
        'google/gemini-2.0-flash-exp:free',
        'nousresearch/hermes-3-llama-3.1-405b:free',
        'mistralai/mistral-7b-instruct:free'
    ];
    
    foreach ($free_models as $model) {
        $data = [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 1000
        ];
        
        $ch = curl_init(OPENROUTER_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'HTTP-Referer: https://medicalregen.kesug.com',
            'X-Title: Medical Report System'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Success!
        if ($http_code === 200 && $response) {
            $result = json_decode($response, true);
            if (isset($result['choices'][0]['message']['content'])) {
                error_log("Successfully used free model: $model");
                return $result['choices'][0]['message']['content'];
            }
        }
        
        // Log the failure details
        if ($error) {
            error_log("Model $model - cURL error: $error");
        } else {
            $result = json_decode($response, true);
            $error_msg = isset($result['error']['message']) ? $result['error']['message'] : 'Unknown error';
            error_log("Model $model failed - HTTP $http_code: $error_msg");
        }
        
        // Don't wait if it's a rate limit (429) - try next model immediately
        if ($http_code !== 429) {
            sleep(1);
        }
    }
    
    error_log("All free models failed, using fallback content");
    return false;
}
?>