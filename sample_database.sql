-- ========================================
-- Medical Report Generation System Database
-- Complete Database Setup with Sample Data
-- ========================================
-- 
-- INSTALLATION INSTRUCTIONS:
-- 1. In phpMyAdmin, select your existing database
-- 2. Click "Import" tab
-- 3. Choose this file and click "Go"
-- 4. Update config.php with your database credentials
-- ========================================

-- ========================================
-- CORE TABLES SETUP
-- ========================================

-- Users table (Admin and Regular Users)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(200) NOT NULL,
    phone VARCHAR(20),
    user_type ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Patients table
CREATE TABLE IF NOT EXISTS patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    age INT NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    dob DATE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Symptoms table (predefined symptoms)
CREATE TABLE IF NOT EXISTS symptoms (
    symptom_id INT AUTO_INCREMENT PRIMARY KEY,
    symptom_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Patient symptoms (many-to-many relationship)
CREATE TABLE IF NOT EXISTS patient_symptoms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    symptom_id INT NOT NULL,
    severity ENUM('Mild', 'Moderate', 'Severe') DEFAULT 'Moderate',
    duration VARCHAR(100),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (symptom_id) REFERENCES symptoms(symptom_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Vital signs table
CREATE TABLE IF NOT EXISTS vital_signs (
    vital_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    report_id INT NULL,
    systolic_bp INT,
    diastolic_bp INT,
    heart_rate INT,
    temperature DECIMAL(4,1),
    weight DECIMAL(5,2),
    height DECIMAL(5,2),
    oxygen_saturation INT,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    recorded_by INT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Allergies table
CREATE TABLE IF NOT EXISTS allergies (
    allergy_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    allergen VARCHAR(200) NOT NULL,
    reaction VARCHAR(500),
    severity ENUM('Mild', 'Moderate', 'Severe') DEFAULT 'Moderate',
    diagnosed_date DATE,
    notes TEXT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Medications table
CREATE TABLE IF NOT EXISTS medications (
    medication_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medication_name VARCHAR(200) NOT NULL,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    start_date DATE,
    end_date DATE,
    prescribed_by VARCHAR(200),
    notes TEXT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Genetics data table
CREATE TABLE IF NOT EXISTS genetics_data (
    genetics_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    data_type VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Attachments table
CREATE TABLE IF NOT EXISTS attachments (
    attachment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Medical reports table (enhanced with follow-up support)
CREATE TABLE IF NOT EXISTS medical_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    user_id INT NOT NULL,
    report_data LONGTEXT NOT NULL,
    summary TEXT,
    possible_conditions LONGTEXT,
    recommended_tests TEXT,
    recommended_medications TEXT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    follow_up_to INT NULL,
    is_follow_up TINYINT(1) DEFAULT 0,
    follow_up_reason TEXT,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (follow_up_to) REFERENCES medical_reports(report_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Doctors table (for reference)
CREATE TABLE IF NOT EXISTS doctors (
    doctor_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    specialization VARCHAR(100),
    license_number VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT,
    appointment_date DATETIME,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Report comparisons table
CREATE TABLE IF NOT EXISTS report_comparisons (
    comparison_id INT AUTO_INCREMENT PRIMARY KEY,
    current_report_id INT NOT NULL,
    previous_report_id INT NOT NULL,
    comparison_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (current_report_id) REFERENCES medical_reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (previous_report_id) REFERENCES medical_reports(report_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- SAMPLE DATA INSERTION
-- ========================================

-- Sample Users (Clear text passwords for demonstration)
-- Admin: admin / admin123
-- Doctor: doctor1 / doctor123
-- User: user1 / user123
-- User: nurse1 / nurse123

INSERT INTO users (username, email, password, full_name, phone, user_type) VALUES 
('admin', 'admin@medicalreports.com', '$2y$10$XuAkcxQwshI8gHQq9q5D5e8zH0k56Cn3mKWw1WhDfctTb2fLxgqGy', 'System Administrator', '555-ADMIN', 'admin'),
('doctor1', 'doctor1@medicalreports.com', '$2y$10$hFxojdjHpMfVjxyydqeTgue6ifaV4Ds4B6Gv9wVQk8UY3VqbhFdLq', 'Dr. Sarah Johnson', '555-DOC1', 'user'),
('user1', 'user1@medicalreports.com', '$2y$10$ktyXPaFt63I5.25hjfzZXelrpMmp/eQcAVagKq7L2RMU72mM3t0Wq', 'Medical Assistant One', '555-USER1', 'user'),
('nurse1', 'nurse1@medicalreports.com', '$2y$10$7udcOVarmT2QBoH6OYlUuOGN5ZlvwrpBedI0byOZtsoWNNSzXo2Ti', 'Nurse Emily Davis', '555-NURSE1', 'user');

-- Common symptoms
INSERT INTO symptoms (symptom_name) VALUES 
('Fever'), ('Vomiting'), ('Cold'), ('Headache'), ('Stomach Pain'),
('Cramps'), ('Sore Throat'), ('Cough'), ('Fatigue'), ('Body Ache'),
('Dizziness'), ('Nausea'), ('Diarrhea'), ('Shortness of Breath'), ('Chest Pain'),
('Back Pain'), ('Joint Pain'), ('Rash'), ('Swelling'), ('Loss of Appetite');

-- Sample doctors
INSERT INTO doctors (name, specialization, license_number, phone, email) VALUES
('Dr. Sarah Johnson', 'Internal Medicine', 'MD12345', '555-DOC1', 'sarah.johnson@hospital.com'),
('Dr. Michael Chen', 'Emergency Medicine', 'MD67890', '555-DOC2', 'michael.chen@hospital.com'),
('Dr. Lisa Brown', 'Family Medicine', 'MD11111', '555-DOC3', 'lisa.brown@clinic.com'),
('Dr. Robert Wilson', 'Cardiology', 'MD22222', '555-DOC4', 'robert.wilson@heartcenter.com');

-- Sample patients
INSERT INTO patients (user_id, name, age, gender, email, phone, dob, description) VALUES
(2, 'John Miller', 45, 'Male', 'john.miller@email.com', '555-0123', '1978-05-15', 'Patient with history of hypertension'),
(2, 'Sarah Wilson', 32, 'Female', 'sarah.wilson@email.com', '555-0199', '1992-03-20', 'Regular checkup patient'),
(3, 'Alice Johnson', 28, 'Female', 'alice@example.com', '5551234567', '1995-08-10', 'Young professional, active lifestyle'),
(3, 'Robert Davis', 55, 'Male', 'robert.davis@email.com', '555-0156', '1968-12-03', 'Senior patient with diabetes'),
(4, 'Emma Thompson', 23, 'Female', 'emma.thompson@email.com', '555-0177', '2000-04-18', 'College student, generally healthy');

-- Sample vital signs
INSERT INTO vital_signs (patient_id, systolic_bp, diastolic_bp, heart_rate, temperature, weight, height, recorded_by) VALUES
(1, 140, 90, 105, 99.0, 185.00, 70.00, 2),
(2, 120, 80, 92, 100.0, 140.00, 65.00, 2),
(3, 110, 70, 72, 98.0, 135.00, 65.00, 3),
(4, 150, 95, 88, 98.5, 200.00, 68.00, 3),
(5, 115, 75, 65, 97.8, 125.00, 64.00, 4);

-- Sample allergies
INSERT INTO allergies (patient_id, allergen, reaction, severity) VALUES
(1, 'Aspirin', 'Mild rash', 'Mild'),
(1, 'Sulfa drugs', 'Severe allergic reaction', 'Severe'),
(2, 'Pollen', 'Seasonal allergies, sneezing', 'Moderate'),
(3, 'Penicillin', 'Hives and swelling', 'Moderate'),
(3, 'Shellfish', 'Anaphylaxis', 'Severe');

-- Sample medications
INSERT INTO medications (patient_id, medication_name, dosage, frequency, start_date, prescribed_by) VALUES
(1, 'Lisinopril', '10mg', 'Once daily', '2025-01-15', 'Dr. Sarah Johnson'),
(2, 'Ibuprofen', '400mg', 'As needed', '2025-10-01', 'Dr. Sarah Johnson'),
(3, 'Birth control pills', '1 tablet', 'Daily', '2024-06-01', 'Dr. Lisa Brown'),
(4, 'Metformin', '500mg', 'Twice daily', '2024-08-15', 'Dr. Michael Chen');

-- Sample patient symptoms
INSERT INTO patient_symptoms (patient_id, symptom_id, severity, duration) VALUES
(1, 1, 'Moderate', '2 days'),    -- John: Fever
(1, 14, 'Severe', '2 hours'),    -- John: Shortness of Breath
(1, 15, 'Severe', '2 hours'),    -- John: Chest Pain
(2, 1, 'Mild', '1 day'),         -- Sarah: Fever
(2, 4, 'Moderate', '3 days'),    -- Sarah: Headache
(2, 12, 'Mild', '2 days'),       -- Sarah: Nausea
(3, 4, 'Mild', '2 days'),        -- Alice: Headache
(3, 9, 'Mild', '2 days'),        -- Alice: Fatigue
(4, 1, 'Moderate', '3 days'),    -- Robert: Fever
(4, 13, 'Moderate', '2 days'),   -- Robert: Diarrhea
(5, 7, 'Mild', '1 day');         -- Emma: Sore Throat

-- Sample medical reports (with AI-generated content examples)
INSERT INTO medical_reports (patient_id, user_id, report_data, summary, possible_conditions, recommended_tests, recommended_medications) VALUES
(1, 2, '{"clinical_assessment": "Based on chest pain and shortness of breath, patient requires immediate evaluation for cardiac conditions.", "differential_diagnosis": [{"condition": "Acute Coronary Syndrome", "confidence": 0.8, "reasoning": "Chest pain with radiation and associated symptoms"}, {"condition": "Pulmonary Embolism", "confidence": 0.15, "reasoning": "Shortness of breath and chest discomfort"}, {"condition": "Anxiety Attack", "confidence": 0.05, "reasoning": "Less likely given symptom severity"}], "prescription_medications": [{"medication": "Aspirin", "dosage": "81mg", "frequency": "Daily", "duration": "Ongoing", "purpose": "Cardioprotective therapy"}, {"medication": "Nitroglycerin", "dosage": "0.4mg", "frequency": "As needed", "duration": "PRN", "purpose": "Chest pain relief"}], "home_remedies": ["Rest and avoid strenuous activity", "Monitor symptoms closely", "Seek immediate care if symptoms worsen"], "lifestyle_recommendations": ["Heart-healthy diet", "Smoking cessation if applicable", "Regular cardiology follow-up"], "follow_up_care": "Immediate cardiology consultation and follow-up within 24 hours", "patient_education": "Understanding cardiac risk factors and when to seek emergency care"}', 'Patient presents with acute chest pain and shortness of breath requiring immediate cardiac evaluation and treatment.', '[{"condition": "Acute Coronary Syndrome", "confidence": 80}, {"condition": "Pulmonary Embolism", "confidence": 15}, {"condition": "Anxiety Attack", "confidence": 5}]', 'ECG; Chest X-ray; Cardiac enzymes; Complete blood count', 'Aspirin 81mg daily; Nitroglycerin 0.4mg as needed for chest pain'),

(2, 2, '{"clinical_assessment": "Patient presents with mild fever and headache consistent with viral upper respiratory infection.", "differential_diagnosis": [{"condition": "Viral Upper Respiratory Infection", "confidence": 0.75, "reasoning": "Typical symptoms and seasonal pattern"}, {"condition": "Early Influenza", "confidence": 0.2, "reasoning": "Fever and systemic symptoms"}, {"condition": "Tension Headache", "confidence": 0.05, "reasoning": "Headache component"}], "prescription_medications": [{"medication": "Acetaminophen", "dosage": "500mg", "frequency": "Every 6 hours", "duration": "3-5 days", "purpose": "Fever and pain relief"}, {"medication": "Ibuprofen", "dosage": "400mg", "frequency": "Every 8 hours", "duration": "As needed", "purpose": "Anti-inflammatory and pain relief"}], "home_remedies": ["Rest and increased fluid intake", "Warm salt water gargles", "Humidifier use for comfort"], "lifestyle_recommendations": ["Adequate sleep", "Nutritious diet", "Hand hygiene to prevent spread"], "follow_up_care": "Return if symptoms worsen or persist beyond 7 days", "patient_education": "Understanding viral illness progression and symptom management"}', 'Mild viral upper respiratory infection with fever and headache, expected to resolve with conservative treatment.', '[{"condition": "Viral Upper Respiratory Infection", "confidence": 75}, {"condition": "Early Influenza", "confidence": 20}, {"condition": "Tension Headache", "confidence": 5}]', 'None required unless symptoms worsen', 'Acetaminophen 500mg every 6 hours; Ibuprofen 400mg every 8 hours as needed');

-- ========================================
-- INDEXES FOR PERFORMANCE
-- ========================================

CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_patients_user_id ON patients(user_id);
CREATE INDEX idx_patient_symptoms_patient_id ON patient_symptoms(patient_id);
CREATE INDEX idx_patient_symptoms_symptom_id ON patient_symptoms(symptom_id);
CREATE INDEX idx_vital_signs_patient_id ON vital_signs(patient_id);
CREATE INDEX idx_allergies_patient_id ON allergies(patient_id);
CREATE INDEX idx_medications_patient_id ON medications(patient_id);
CREATE INDEX idx_medical_reports_patient_id ON medical_reports(patient_id);
CREATE INDEX idx_medical_reports_user_id ON medical_reports(user_id);
CREATE INDEX idx_medical_reports_follow_up ON medical_reports(follow_up_to);

-- ========================================
-- SETUP COMPLETE
-- ========================================

-- Show completion message
SELECT 'Database setup complete with sample data!' as Status;
SELECT COUNT(*) as Total_Users FROM users;
SELECT COUNT(*) as Total_Patients FROM patients;
SELECT COUNT(*) as Total_Symptoms FROM symptoms;
SELECT COUNT(*) as Total_Reports FROM medical_reports;