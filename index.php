<?php
// Disable error display for production
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'config.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="landing-page">
    <div class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Automated Medical Report Generation</h1>
                <p class="hero-subtitle">AI-Powered Personalized Medicine & Intelligent Diagnostic Reports</p>
                <p class="hero-description">
                    Our advanced system uses cutting-edge LLM technology to analyze patient symptoms, 
                    medical history, and genetic data to generate comprehensive medical reports with 
                    diagnostic insights, recommended tests, and personalized treatment plans.
                </p>
                <div class="hero-buttons">
                    <a href="login.php" class="btn btn-primary" data-testid="login-btn">Login</a>
                    <a href="register.php" class="btn btn-secondary" data-testid="register-btn">Register</a>
                </div>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-hospital-user"></i></div>
                    <h3>AI-Powered Analysis</h3>
                    <p>Advanced LLM analyzes symptoms and medical history to provide accurate diagnostic insights</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                    <h3>Comprehensive Reports</h3>
                    <p>Detailed medical reports with possible conditions, confidence scores, and reasoning</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-pills"></i></div>
                    <h3>Personalized Medicine</h3>
                    <p>Customized treatment recommendations based on patient data and genetic factors</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-file-medical"></i></div>
                    <h3>Patient History</h3>
                    <p>Track all medical reports and follow-ups in one secure location</p>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2025 <?php echo SITE_NAME; ?>. All rights reserved.</p>
    </footer>
</body>
</html>