-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2025 at 09:54 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `medical_report_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `allergies`
--

CREATE TABLE `allergies` (
  `allergy_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `allergen` varchar(200) NOT NULL,
  `reaction` varchar(500) DEFAULT NULL,
  `severity` enum('Mild','Moderate','Severe') DEFAULT 'Moderate',
  `diagnosed_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allergies`
--

INSERT INTO `allergies` (`allergy_id`, `patient_id`, `allergen`, `reaction`, `severity`, `diagnosed_date`, `notes`) VALUES
(1, 1, 'Aspirin', 'Mild rash', 'Mild', NULL, NULL),
(2, 1, 'Sulfa drugs', 'Severe allergic reaction', 'Severe', NULL, NULL),
(3, 2, 'Pollen', 'Seasonal allergies, sneezing', 'Moderate', NULL, NULL),
(4, 3, 'Penicillin', 'Hives and swelling', 'Moderate', NULL, NULL),
(5, 3, 'Shellfish', 'Anaphylaxis', 'Severe', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `appointment_date` datetime DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `attachment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `doctor_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`doctor_id`, `name`, `specialization`, `license_number`, `phone`, `email`, `created_at`) VALUES
(1, 'Dr. Sarah Johnson', 'Internal Medicine', 'MD12345', '555-DOC1', 'sarah.johnson@hospital.com', '2025-11-23 20:22:59'),
(2, 'Dr. Michael Chen', 'Emergency Medicine', 'MD67890', '555-DOC2', 'michael.chen@hospital.com', '2025-11-23 20:22:59'),
(3, 'Dr. Lisa Brown', 'Family Medicine', 'MD11111', '555-DOC3', 'lisa.brown@clinic.com', '2025-11-23 20:22:59'),
(4, 'Dr. Robert Wilson', 'Cardiology', 'MD22222', '555-DOC4', 'robert.wilson@heartcenter.com', '2025-11-23 20:22:59');

-- --------------------------------------------------------

--
-- Table structure for table `genetics_data`
--

CREATE TABLE `genetics_data` (
  `genetics_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `data_type` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `genetics_data`
--

INSERT INTO `genetics_data` (`genetics_id`, `patient_id`, `data_type`, `details`, `created_at`) VALUES
(1, 8, 'The patient has a history of mild seasonal asthma diagnosed during childhood', 'The patient has a history of mild seasonal asthma diagnosed during childhood', '2025-11-23 20:32:52'),
(2, 8, 'currently not on regular medication. No known genetic disorders. Family history includes hypertensio', 'currently not on regular medication. No known genetic disorders. Family history includes hypertension in the father and type-2 diabetes in the maternal grandmother. No prior surgeries. No known heart disease or chronic illnesses.', '2025-11-23 20:32:52');

-- --------------------------------------------------------

--
-- Table structure for table `medical_reports`
--

CREATE TABLE `medical_reports` (
  `report_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_data` longtext NOT NULL,
  `summary` text DEFAULT NULL,
  `possible_conditions` longtext DEFAULT NULL,
  `recommended_tests` text DEFAULT NULL,
  `recommended_medications` text DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `follow_up_to` int(11) DEFAULT NULL,
  `is_follow_up` tinyint(1) DEFAULT 0,
  `follow_up_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medical_reports`
--

INSERT INTO `medical_reports` (`report_id`, `patient_id`, `user_id`, `report_data`, `summary`, `possible_conditions`, `recommended_tests`, `recommended_medications`, `generated_at`, `follow_up_to`, `is_follow_up`, `follow_up_reason`) VALUES
(1, 1, 2, '{\"clinical_assessment\": \"Based on chest pain and shortness of breath, patient requires immediate evaluation for cardiac conditions.\", \"differential_diagnosis\": [{\"condition\": \"Acute Coronary Syndrome\", \"confidence\": 0.8, \"reasoning\": \"Chest pain with radiation and associated symptoms\"}, {\"condition\": \"Pulmonary Embolism\", \"confidence\": 0.15, \"reasoning\": \"Shortness of breath and chest discomfort\"}, {\"condition\": \"Anxiety Attack\", \"confidence\": 0.05, \"reasoning\": \"Less likely given symptom severity\"}], \"prescription_medications\": [{\"medication\": \"Aspirin\", \"dosage\": \"81mg\", \"frequency\": \"Daily\", \"duration\": \"Ongoing\", \"purpose\": \"Cardioprotective therapy\"}, {\"medication\": \"Nitroglycerin\", \"dosage\": \"0.4mg\", \"frequency\": \"As needed\", \"duration\": \"PRN\", \"purpose\": \"Chest pain relief\"}], \"home_remedies\": [\"Rest and avoid strenuous activity\", \"Monitor symptoms closely\", \"Seek immediate care if symptoms worsen\"], \"lifestyle_recommendations\": [\"Heart-healthy diet\", \"Smoking cessation if applicable\", \"Regular cardiology follow-up\"], \"follow_up_care\": \"Immediate cardiology consultation and follow-up within 24 hours\", \"patient_education\": \"Understanding cardiac risk factors and when to seek emergency care\"}', 'Patient presents with acute chest pain and shortness of breath requiring immediate cardiac evaluation and treatment.', '[{\"condition\": \"Acute Coronary Syndrome\", \"confidence\": 80}, {\"condition\": \"Pulmonary Embolism\", \"confidence\": 15}, {\"condition\": \"Anxiety Attack\", \"confidence\": 5}]', 'ECG; Chest X-ray; Cardiac enzymes; Complete blood count', 'Aspirin 81mg daily; Nitroglycerin 0.4mg as needed for chest pain', '2025-11-23 20:22:59', NULL, 0, NULL),
(2, 2, 2, '{\"clinical_assessment\": \"Patient presents with mild fever and headache consistent with viral upper respiratory infection.\", \"differential_diagnosis\": [{\"condition\": \"Viral Upper Respiratory Infection\", \"confidence\": 0.75, \"reasoning\": \"Typical symptoms and seasonal pattern\"}, {\"condition\": \"Early Influenza\", \"confidence\": 0.2, \"reasoning\": \"Fever and systemic symptoms\"}, {\"condition\": \"Tension Headache\", \"confidence\": 0.05, \"reasoning\": \"Headache component\"}], \"prescription_medications\": [{\"medication\": \"Acetaminophen\", \"dosage\": \"500mg\", \"frequency\": \"Every 6 hours\", \"duration\": \"3-5 days\", \"purpose\": \"Fever and pain relief\"}, {\"medication\": \"Ibuprofen\", \"dosage\": \"400mg\", \"frequency\": \"Every 8 hours\", \"duration\": \"As needed\", \"purpose\": \"Anti-inflammatory and pain relief\"}], \"home_remedies\": [\"Rest and increased fluid intake\", \"Warm salt water gargles\", \"Humidifier use for comfort\"], \"lifestyle_recommendations\": [\"Adequate sleep\", \"Nutritious diet\", \"Hand hygiene to prevent spread\"], \"follow_up_care\": \"Return if symptoms worsen or persist beyond 7 days\", \"patient_education\": \"Understanding viral illness progression and symptom management\"}', 'Mild viral upper respiratory infection with fever and headache, expected to resolve with conservative treatment.', '[{\"condition\": \"Viral Upper Respiratory Infection\", \"confidence\": 75}, {\"condition\": \"Early Influenza\", \"confidence\": 20}, {\"condition\": \"Tension Headache\", \"confidence\": 5}]', 'None required unless symptoms worsen', 'Acetaminophen 500mg every 6 hours; Ibuprofen 400mg every 8 hours as needed', '2025-11-23 20:22:59', NULL, 0, NULL),
(3, 6, 1, '{\"clinical_assessment\":\"Medical evaluation needed based on reported symptoms. Please consult healthcare provider.\",\"differential_diagnosis\":[],\"diagnostic_tests\":[],\"prescription_medications\":[],\"home_remedies\":[],\"lifestyle_recommendations\":[],\"follow_up_care\":\"\",\"patient_education\":\"\"}', 'Medical evaluation needed based on reported symptoms. Please consult healthcare provider.', '[]', '', '', '2025-11-23 20:26:54', NULL, 0, NULL),
(4, 7, 1, '{\"clinical_assessment\":\"Medical evaluation needed based on reported symptoms. Please consult healthcare provider.\",\"differential_diagnosis\":[],\"diagnostic_tests\":[],\"prescription_medications\":[],\"home_remedies\":[],\"lifestyle_recommendations\":[],\"follow_up_care\":\"\",\"patient_education\":\"\"}', 'Medical evaluation needed based on reported symptoms. Please consult healthcare provider.', '[]', '', '', '2025-11-23 20:28:41', 3, 1, 'Feeling bettter, no more fever'),
(5, 8, 1, '{\"clinical_assessment\":\"Patient Marshall Cat (age 26, Male) presents with Cold, Dizziness, Headache. The patient reports experiencing intermittent body ache and dizziness for the past three days. Sympt... Based on the reported symptoms, a comprehensive medical evaluation is suggested. The following is a generated analysis for educational purposes.\",\"differential_diagnosis\":[{\"condition\":\"Viral Upper Respiratory Infection\",\"confidence\":0.45,\"reasoning\":\"Consistent with cough, cold, and fatigue symptoms\"},{\"condition\":\"Musculoskeletal Strain\",\"confidence\":0.35,\"reasoning\":\"Consistent with back pain, body aches, and cramps\"},{\"condition\":\"Influenza-like Illness\",\"confidence\":0.2,\"reasoning\":\"Combination of systemic symptoms and respiratory issues\"}],\"diagnostic_tests\":[\"Complete Blood Count (CBC)\",\"Chest X-ray (if chest pain\\/cough persists)\",\"Physical Examination\",\"Vital Signs Assessment\"],\"prescription_medications\":[{\"medication\":\"Ibuprofen\",\"dosage\":\"400mg\",\"frequency\":\"Every 6-8 hours with food\",\"duration\":\"3-5 days\",\"purpose\":\"Pain and inflammation relief\"},{\"medication\":\"Acetaminophen\",\"dosage\":\"500mg\",\"frequency\":\"Every 6 hours\",\"duration\":\"As needed\",\"purpose\":\"Pain relief\"},{\"medication\":\"Dextromethorphan\",\"dosage\":\"10ml\",\"frequency\":\"Every 4-6 hours\",\"duration\":\"While coughing persists\",\"purpose\":\"Cough suppressant\"},{\"medication\":\"Guaifenesin\",\"dosage\":\"200-400mg\",\"frequency\":\"Every 4 hours\",\"duration\":\"As needed\",\"purpose\":\"Expectorant\"}],\"home_remedies\":[\"Rest and hydration\",\"Warm compresses for muscle pain\",\"Steam inhalation for respiratory symptoms\",\"Gentle stretching\"],\"lifestyle_recommendations\":[\"Avoid strenuous activity\",\"Maintain good posture\",\"Ensure adequate sleep\",\"Stay hydrated\"],\"follow_up_care\":\"Schedule follow-up appointment if symptoms persist beyond 5-7 days or if chest pain worsens.\",\"patient_education\":\"Viral infections often resolve on their own. Musculoskeletal pain may require rest and gentle movement. Seek immediate care for severe chest pain or difficulty breathing.\"}', 'Patient Marshall Cat (age 26, Male) presents with Cold, Dizziness, Headache. The patient reports experiencing intermittent body ache and dizziness for the past three days. Sympt... Based on the reported symptoms, a comprehensive medical evaluation is suggested. The following is a generated analysis for educational purposes.', '[{\"condition\":\"Viral Upper Respiratory Infection\",\"confidence\":0.45,\"reasoning\":\"Consistent with cough, cold, and fatigue symptoms\"},{\"condition\":\"Musculoskeletal Strain\",\"confidence\":0.35,\"reasoning\":\"Consistent with back pain, body aches, and cramps\"},{\"condition\":\"Influenza-like Illness\",\"confidence\":0.2,\"reasoning\":\"Combination of systemic symptoms and respiratory issues\"}]', 'Complete Blood Count (CBC); Chest X-ray (if chest pain/cough persists); Physical Examination; Vital Signs Assessment', 'Ibuprofen 400mg - Every 6-8 hours with food for 3-5 days (Pain and inflammation relief); Acetaminophen 500mg - Every 6 hours for As needed (Pain relief); Dextromethorphan 10ml - Every 4-6 hours for While coughing persists (Cough suppressant); Guaifenesin 200-400mg - Every 4 hours for As needed (Expectorant)', '2025-11-23 20:33:46', NULL, 0, NULL),
(6, 9, 1, '{\"clinical_assessment\":\"Based on the follow-up visit and current status, the patient\'s symptoms of cold, dizziness, and headache have noticeably improved. The body ache has reduced significantly, and dizziness is less frequent. Energy levels have improved, and the patient is able to perform daily activities with less discomfort. This improvement is likely due to the patient\'s good hydration and rest. The patient\'s current status suggests a resolution of the initial symptoms, and no new symptoms have appeared.\",\"differential_diagnosis\":[{\"condition\":\"Viral Exits\",\"confidence\":0.9,\"reasoning\":\"The patient\'s symptoms, such as cold and headache, are consistent with a viral infection. The improvement in symptoms, especially the reduction in body ache and dizziness, supports this diagnosis.\"},{\"condition\":\"Anxiety-Related Headache\",\"confidence\":0.1,\"reasoning\":\"Although the patient\'s symptoms have improved, there is still a possibility of an anxiety-related headache. Further evaluation is necessary to rule out this condition.\"},{\"condition\":\"Other Possibility\",\"confidence\":0.05,\"reasoning\":\"A less likely option is a more serious condition, such as a neurological disorder. However, the patient\'s symptoms have resolved, and this is unlikely.\"}],\"diagnostic_tests\":[\"Blood work\",\"Physical examination\",\"Other relevant tests\"],\"prescription_medications\":[{\"medication\":\"Continue with current medication\",\"dosage\":\"No changes\",\"frequency\":\"As prescribed\",\"duration\":\"Ongoing\",\"purpose\":\"Continue treatment as usual\"}],\"home_remedies\":[\"Rest and hydration\",\"Monitor symptoms closely\",\"Avoid strenuous activities\"],\"lifestyle_recommendations\":[\"Maintain good hydration\",\"Continue rest and relaxation\",\"Avoid triggers that may exacerbate symptoms\"],\"follow_up_care\":\"Return if symptoms worsen or persist beyond 2 weeks\",\"patient_education\":\"The patient\'s symptoms have resolved due to good hydration and rest. Continue to monitor symptoms and seek medical attention if they worsen or persist. Lifestyle changes, such as maintaining good hydration and avoiding triggers, can help prevent future episodes.\"}', 'Based on the follow-up visit and current status, the patient\'s symptoms of cold, dizziness, and headache have noticeably improved. The body ache has reduced significantly, and dizziness is less frequent. Energy levels have improved, and the patient is able to perform daily activities with less discomfort. This improvement is likely due to the patient\'s good hydration and rest. The patient\'s current status suggests a resolution of the initial symptoms, and no new symptoms have appeared.', '[{\"condition\":\"Viral Exits\",\"confidence\":0.9,\"reasoning\":\"The patient\'s symptoms, such as cold and headache, are consistent with a viral infection. The improvement in symptoms, especially the reduction in body ache and dizziness, supports this diagnosis.\"},{\"condition\":\"Anxiety-Related Headache\",\"confidence\":0.1,\"reasoning\":\"Although the patient\'s symptoms have improved, there is still a possibility of an anxiety-related headache. Further evaluation is necessary to rule out this condition.\"},{\"condition\":\"Other Possibility\",\"confidence\":0.05,\"reasoning\":\"A less likely option is a more serious condition, such as a neurological disorder. However, the patient\'s symptoms have resolved, and this is unlikely.\"}]', 'Blood work; Physical examination; Other relevant tests', 'Continue with current medication No changes - As prescribed for Ongoing (Continue treatment as usual)', '2025-11-23 20:35:33', 5, 1, 'Symptom Description (Follow-Up Report)\r\nThe patient reports noticeable improvement in several symptoms. Body ache has reduced significantly, now mild and only present occasionally. Dizziness is less frequent and occurs mainly when standing up too quickly. Energy levels have slightly improved, and the patient is able to perform daily activities with less discomfort. No new symptoms have appeared. Hydration and rest have helped, and overall severity is lower compared to the previous report.\r\n\r\nPrevious Medical History &amp; Genetic Data\r\nNo changes since the last report. Seasonal asthma history remains stable. Family medical history is unchanged, including hypertension (father) and type-2 diabetes (maternal grandmother). No new medical events or diagnoses reported.');

-- --------------------------------------------------------

--
-- Table structure for table `medications`
--

CREATE TABLE `medications` (
  `medication_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `medication_name` varchar(200) NOT NULL,
  `dosage` varchar(100) DEFAULT NULL,
  `frequency` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `prescribed_by` varchar(200) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medications`
--

INSERT INTO `medications` (`medication_id`, `patient_id`, `medication_name`, `dosage`, `frequency`, `start_date`, `end_date`, `prescribed_by`, `notes`) VALUES
(1, 1, 'Lisinopril', '10mg', 'Once daily', '2025-01-15', NULL, 'Dr. Sarah Johnson', NULL),
(2, 2, 'Ibuprofen', '400mg', 'As needed', '2025-10-01', NULL, 'Dr. Sarah Johnson', NULL),
(3, 3, 'Birth control pills', '1 tablet', 'Daily', '2024-06-01', NULL, 'Dr. Lisa Brown', NULL),
(4, 4, 'Metformin', '500mg', 'Twice daily', '2024-08-15', NULL, 'Dr. Michael Chen', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `user_id`, `name`, `age`, `gender`, `email`, `phone`, `dob`, `description`, `created_at`, `updated_at`) VALUES
(1, 2, 'John Miller', 45, 'Male', 'john.miller@email.com', '555-0123', '1978-05-15', 'Patient with history of hypertension', '2025-11-23 20:22:59', '2025-11-23 20:22:59'),
(2, 2, 'Sarah Wilson', 32, 'Female', 'sarah.wilson@email.com', '555-0199', '1992-03-20', 'Regular checkup patient', '2025-11-23 20:22:59', '2025-11-23 20:22:59'),
(3, 3, 'Alice Johnson', 28, 'Female', 'alice@example.com', '5551234567', '1995-08-10', 'Young professional, active lifestyle', '2025-11-23 20:22:59', '2025-11-23 20:22:59'),
(4, 3, 'Robert Davis', 55, 'Male', 'robert.davis@email.com', '555-0156', '1968-12-03', 'Senior patient with diabetes', '2025-11-23 20:22:59', '2025-11-23 20:22:59'),
(5, 4, 'Emma Thompson', 23, 'Female', 'emma.thompson@email.com', '555-0177', '2000-04-18', 'College student, generally healthy', '2025-11-23 20:22:59', '2025-11-23 20:22:59'),
(6, 1, 'AAAA', 25, 'Male', '', '', NULL, 'Back Pain\r\n\r\nBody Ache\r\n\r\nChest Pain\r\n\r\nCold\r\n\r\nCough\r\n\r\nCramps', '2025-11-23 20:26:45', '2025-11-23 20:26:45'),
(7, 1, 'AAAA', 25, 'Male', '', '', NULL, 'Back Pain\r\n\r\nBody Ache\r\n\r\nChest Pain\r\n\r\nCold\r\n\r\nCough\r\n\r\nCramps', '2025-11-23 20:28:33', '2025-11-23 20:28:33'),
(8, 1, 'Marshall Cat', 26, 'Male', '', '', NULL, 'The patient reports experiencing intermittent body ache and dizziness for the past three days. Symptoms began gradually and have slightly worsened over time. They describe the dizziness as a lightheaded feeling that comes and goes, especially when standing up quickly. Body ache is mild to moderate, mostly around the lower back and legs. No major triggers identified. No recent travel or exposure to sick contacts. Hydration level is moderate. No episodes of fainting, confusion, or severe pain.', '2025-11-23 20:32:52', '2025-11-23 20:32:52'),
(9, 1, 'Marshall Cat', 26, 'Male', '', '', NULL, 'The patient reports experiencing intermittent body ache and dizziness for the past three days. Symptoms began gradually and have slightly worsened over time. They describe the dizziness as a lightheaded feeling that comes and goes, especially when standing up quickly. Body ache is mild to moderate, mostly around the lower back and legs. No major triggers identified. No recent travel or exposure to sick contacts. Hydration level is moderate. No episodes of fainting, confusion, or severe pain.', '2025-11-23 20:35:00', '2025-11-23 20:35:00');

-- --------------------------------------------------------

--
-- Table structure for table `patient_symptoms`
--

CREATE TABLE `patient_symptoms` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `symptom_id` int(11) NOT NULL,
  `severity` enum('Mild','Moderate','Severe') DEFAULT 'Moderate',
  `duration` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient_symptoms`
--

INSERT INTO `patient_symptoms` (`id`, `patient_id`, `symptom_id`, `severity`, `duration`) VALUES
(1, 1, 1, 'Moderate', '2 days'),
(2, 1, 14, 'Severe', '2 hours'),
(3, 1, 15, 'Severe', '2 hours'),
(4, 2, 1, 'Mild', '1 day'),
(5, 2, 4, 'Moderate', '3 days'),
(6, 2, 12, 'Mild', '2 days'),
(7, 3, 4, 'Mild', '2 days'),
(8, 3, 9, 'Mild', '2 days'),
(9, 4, 1, 'Moderate', '3 days'),
(10, 4, 13, 'Moderate', '2 days'),
(11, 5, 7, 'Mild', '1 day'),
(12, 6, 16, 'Moderate', NULL),
(13, 6, 8, 'Moderate', NULL),
(14, 6, 9, 'Moderate', NULL),
(15, 7, 16, 'Moderate', NULL),
(16, 7, 8, 'Moderate', NULL),
(17, 7, 9, 'Moderate', NULL),
(18, 8, 3, 'Moderate', NULL),
(19, 8, 11, 'Moderate', NULL),
(20, 8, 4, 'Moderate', NULL),
(21, 9, 3, 'Moderate', NULL),
(22, 9, 11, 'Moderate', NULL),
(23, 9, 4, 'Moderate', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `report_comparisons`
--

CREATE TABLE `report_comparisons` (
  `comparison_id` int(11) NOT NULL,
  `current_report_id` int(11) NOT NULL,
  `previous_report_id` int(11) NOT NULL,
  `comparison_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `symptoms`
--

CREATE TABLE `symptoms` (
  `symptom_id` int(11) NOT NULL,
  `symptom_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `symptoms`
--

INSERT INTO `symptoms` (`symptom_id`, `symptom_name`, `created_at`) VALUES
(1, 'Fever', '2025-11-23 20:22:59'),
(2, 'Vomiting', '2025-11-23 20:22:59'),
(3, 'Cold', '2025-11-23 20:22:59'),
(4, 'Headache', '2025-11-23 20:22:59'),
(5, 'Stomach Pain', '2025-11-23 20:22:59'),
(6, 'Cramps', '2025-11-23 20:22:59'),
(7, 'Sore Throat', '2025-11-23 20:22:59'),
(8, 'Cough', '2025-11-23 20:22:59'),
(9, 'Fatigue', '2025-11-23 20:22:59'),
(10, 'Body Ache', '2025-11-23 20:22:59'),
(11, 'Dizziness', '2025-11-23 20:22:59'),
(12, 'Nausea', '2025-11-23 20:22:59'),
(13, 'Diarrhea', '2025-11-23 20:22:59'),
(14, 'Shortness of Breath', '2025-11-23 20:22:59'),
(15, 'Chest Pain', '2025-11-23 20:22:59'),
(16, 'Back Pain', '2025-11-23 20:22:59'),
(17, 'Joint Pain', '2025-11-23 20:22:59'),
(18, 'Rash', '2025-11-23 20:22:59'),
(19, 'Swelling', '2025-11-23 20:22:59'),
(20, 'Loss of Appetite', '2025-11-23 20:22:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(200) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `user_type` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `full_name`, `phone`, `user_type`, `created_at`, `updated_at`, `last_login`, `status`) VALUES
(1, 'admin', 'admin@medicalreports.com', '$2y$10$XuAkcxQwshI8gHQq9q5D5e8zH0k56Cn3mKWw1WhDfctTb2fLxgqGy', 'System Administrator', '555-ADMIN', 'admin', '2025-11-23 20:22:59', '2025-11-23 20:23:31', '2025-11-23 20:23:31', 'active'),
(2, 'doctor1', 'doctor1@medicalreports.com', '$2y$10$hFxojdjHpMfVjxyydqeTgue6ifaV4Ds4B6Gv9wVQk8UY3VqbhFdLq', 'Dr. Sarah Johnson', '555-DOC1', 'user', '2025-11-23 20:22:59', '2025-11-23 20:22:59', NULL, 'active'),
(3, 'user1', 'user1@medicalreports.com', '$2y$10$ktyXPaFt63I5.25hjfzZXelrpMmp/eQcAVagKq7L2RMU72mM3t0Wq', 'Medical Assistant One', '555-USER1', 'user', '2025-11-23 20:22:59', '2025-11-23 20:22:59', NULL, 'active'),
(4, 'nurse1', 'nurse1@medicalreports.com', '$2y$10$7udcOVarmT2QBoH6OYlUuOGN5ZlvwrpBedI0byOZtsoWNNSzXo2Ti', 'Nurse Emily Davis', '555-NURSE1', 'user', '2025-11-23 20:22:59', '2025-11-23 20:22:59', NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `vital_signs`
--

CREATE TABLE `vital_signs` (
  `vital_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `report_id` int(11) DEFAULT NULL,
  `systolic_bp` int(11) DEFAULT NULL,
  `diastolic_bp` int(11) DEFAULT NULL,
  `heart_rate` int(11) DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `oxygen_saturation` int(11) DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `recorded_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vital_signs`
--

INSERT INTO `vital_signs` (`vital_id`, `patient_id`, `report_id`, `systolic_bp`, `diastolic_bp`, `heart_rate`, `temperature`, `weight`, `height`, `oxygen_saturation`, `recorded_at`, `recorded_by`) VALUES
(1, 1, NULL, 140, 90, 105, 99.0, 185.00, 70.00, NULL, '2025-11-23 20:22:59', 2),
(2, 2, NULL, 120, 80, 92, 100.0, 140.00, 65.00, NULL, '2025-11-23 20:22:59', 2),
(3, 3, NULL, 110, 70, 72, 98.0, 135.00, 65.00, NULL, '2025-11-23 20:22:59', 3),
(4, 4, NULL, 150, 95, 88, 98.5, 200.00, 68.00, NULL, '2025-11-23 20:22:59', 3),
(5, 5, NULL, 115, 75, 65, 97.8, 125.00, 64.00, NULL, '2025-11-23 20:22:59', 4);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `allergies`
--
ALTER TABLE `allergies`
  ADD PRIMARY KEY (`allergy_id`),
  ADD KEY `idx_allergies_patient_id` (`patient_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`attachment_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`doctor_id`);

--
-- Indexes for table `genetics_data`
--
ALTER TABLE `genetics_data`
  ADD PRIMARY KEY (`genetics_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `medical_reports`
--
ALTER TABLE `medical_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `idx_medical_reports_patient_id` (`patient_id`),
  ADD KEY `idx_medical_reports_user_id` (`user_id`),
  ADD KEY `idx_medical_reports_follow_up` (`follow_up_to`);

--
-- Indexes for table `medications`
--
ALTER TABLE `medications`
  ADD PRIMARY KEY (`medication_id`),
  ADD KEY `idx_medications_patient_id` (`patient_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD KEY `idx_patients_user_id` (`user_id`);

--
-- Indexes for table `patient_symptoms`
--
ALTER TABLE `patient_symptoms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patient_symptoms_patient_id` (`patient_id`),
  ADD KEY `idx_patient_symptoms_symptom_id` (`symptom_id`);

--
-- Indexes for table `report_comparisons`
--
ALTER TABLE `report_comparisons`
  ADD PRIMARY KEY (`comparison_id`),
  ADD KEY `current_report_id` (`current_report_id`),
  ADD KEY `previous_report_id` (`previous_report_id`);

--
-- Indexes for table `symptoms`
--
ALTER TABLE `symptoms`
  ADD PRIMARY KEY (`symptom_id`),
  ADD UNIQUE KEY `symptom_name` (`symptom_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_username` (`username`),
  ADD KEY `idx_users_email` (`email`);

--
-- Indexes for table `vital_signs`
--
ALTER TABLE `vital_signs`
  ADD PRIMARY KEY (`vital_id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_vital_signs_patient_id` (`patient_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `allergies`
--
ALTER TABLE `allergies`
  MODIFY `allergy_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `attachment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `doctor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `genetics_data`
--
ALTER TABLE `genetics_data`
  MODIFY `genetics_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `medical_reports`
--
ALTER TABLE `medical_reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `medications`
--
ALTER TABLE `medications`
  MODIFY `medication_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `patient_symptoms`
--
ALTER TABLE `patient_symptoms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `report_comparisons`
--
ALTER TABLE `report_comparisons`
  MODIFY `comparison_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `symptoms`
--
ALTER TABLE `symptoms`
  MODIFY `symptom_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vital_signs`
--
ALTER TABLE `vital_signs`
  MODIFY `vital_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `allergies`
--
ALTER TABLE `allergies`
  ADD CONSTRAINT `allergies_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE;

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`) ON DELETE SET NULL;

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE;

--
-- Constraints for table `genetics_data`
--
ALTER TABLE `genetics_data`
  ADD CONSTRAINT `genetics_data_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE;

--
-- Constraints for table `medical_reports`
--
ALTER TABLE `medical_reports`
  ADD CONSTRAINT `medical_reports_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medical_reports_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medical_reports_ibfk_3` FOREIGN KEY (`follow_up_to`) REFERENCES `medical_reports` (`report_id`) ON DELETE SET NULL;

--
-- Constraints for table `medications`
--
ALTER TABLE `medications`
  ADD CONSTRAINT `medications_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE;

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `patient_symptoms`
--
ALTER TABLE `patient_symptoms`
  ADD CONSTRAINT `patient_symptoms_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `patient_symptoms_ibfk_2` FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`symptom_id`) ON DELETE CASCADE;

--
-- Constraints for table `report_comparisons`
--
ALTER TABLE `report_comparisons`
  ADD CONSTRAINT `report_comparisons_ibfk_1` FOREIGN KEY (`current_report_id`) REFERENCES `medical_reports` (`report_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `report_comparisons_ibfk_2` FOREIGN KEY (`previous_report_id`) REFERENCES `medical_reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `vital_signs`
--
ALTER TABLE `vital_signs`
  ADD CONSTRAINT `vital_signs_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vital_signs_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
