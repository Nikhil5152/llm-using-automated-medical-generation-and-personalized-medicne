<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link" data-testid="home-link">Home</a>
                <a href="about.php" class="nav-link active" data-testid="about-link">About</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="nav-link" data-testid="dashboard-link">Dashboard</a>
                    <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link" data-testid="login-link">Login</a>
                    <a href="register.php" class="nav-link" data-testid="register-link">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <div class="container" style="padding: 60px 20px;">
        <div style="max-width: 900px; margin: 0 auto; background: white; padding: 50px; border-radius: 16px; box-shadow: var(--shadow-lg);">
            <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; text-align: center; color: var(--primary-color); margin-bottom: 20px;">About Our System</h1>
            
            <div style="margin-bottom: 40px;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 15px;">Our Mission</h2>
                <p style="font-size: 1.1rem; line-height: 1.8; color: var(--text-secondary);">
                    The Automated Medical Report Generation System is designed to revolutionize healthcare documentation 
                    by leveraging cutting-edge artificial intelligence and machine learning technologies. Our mission is 
                    to provide healthcare professionals and patients with accurate, comprehensive, and personalized medical 
                    reports that aid in diagnosis, treatment planning, and patient care.
                </p>
            </div>
            
            <div style="margin-bottom: 40px;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 15px;">What We Do</h2>
                <p style="font-size: 1.1rem; line-height: 1.8; color: var(--text-secondary); margin-bottom: 15px;">
                    Our system analyzes patient symptoms, medical history, and genetic data using advanced Large Language 
                    Models (LLMs) to generate detailed medical reports that include:
                </p>
                <ul style="font-size: 1.1rem; line-height: 2; color: var(--text-secondary); padding-left: 30px;">
                    <li>Clinical summaries based on patient presentation</li>
                    <li>Possible medical conditions with confidence scores and reasoning</li>
                    <li>Recommended diagnostic tests for accurate diagnosis</li>
                    <li>Personalized treatment and medication recommendations</li>
                    <li>Complete patient history tracking for follow-ups</li>
                </ul>
            </div>
            
            <div style="margin-bottom: 40px;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 15px;">How It Works</h2>
                <div style="background: var(--bg-light); padding: 25px; border-radius: 12px; border-left: 4px solid var(--primary-color);">
                    <ol style="font-size: 1.1rem; line-height: 2; color: var(--text-secondary); padding-left: 20px;">
                        <li><strong>Data Collection:</strong> Clinicians or patients enter basic patient information and symptoms</li>
                        <li><strong>AI Analysis:</strong> Our LLM processes the data using medical knowledge and best practices</li>
                        <li><strong>Report Generation:</strong> A comprehensive medical report is created with diagnostic insights</li>
                        <li><strong>Review & Storage:</strong> Reports are saved for future reference and follow-up consultations</li>
                        <li><strong>Continuous Learning:</strong> The system improves over time with more data and feedback</li>
                    </ol>
                </div>
            </div>
            
            <div style="margin-bottom: 40px;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 15px;">Technology Stack</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="background: var(--bg-light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-microscope text-primary"></i></div>
                        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">AI-Powered</h3>
                        <p style="color: var(--text-secondary); font-size: 0.95rem;">OpenRouter LLM Integration</p>
                    </div>
                    <div style="background: var(--bg-light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-database text-primary"></i></div>
                        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Secure Storage</h3>
                        <p style="color: var(--text-secondary); font-size: 0.95rem;">MySQL Database</p>
                    </div>
                    <div style="background: var(--bg-light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-globe text-primary"></i></div>
                        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Web-Based</h3>
                        <p style="color: var(--text-secondary); font-size: 0.95rem;">PHP Backend</p>
                    </div>
                    <div style="background: var(--bg-light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-lock text-primary"></i></div>
                        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Privacy First</h3>
                        <p style="color: var(--text-secondary); font-size: 0.95rem;">Encrypted & Secure</p>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 40px;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 15px;">Key Features</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div style="padding: 20px; border: 2px solid var(--border-color); border-radius: 10px;">
                        <h3 style="font-size: 1.2rem; color: var(--primary-color); margin-bottom: 10px;">AI-Powered Analysis</h3>
                        <p style="color: var(--text-secondary);">Advanced LLM technology analyzes symptoms and provides accurate diagnostic insights</p>
                    </div>
                    <div style="padding: 20px; border: 2px solid var(--border-color); border-radius: 10px;">
                        <h3 style="font-size: 1.2rem; color: var(--primary-color); margin-bottom: 10px;">Comprehensive Reports</h3>
                        <p style="color: var(--text-secondary);">Detailed medical reports with conditions, tests, and treatment recommendations</p>
                    </div>
                    <div style="padding: 20px; border: 2px solid var(--border-color); border-radius: 10px;">
                        <h3 style="font-size: 1.2rem; color: var(--primary-color); margin-bottom: 10px;">Patient History</h3>
                        <p style="color: var(--text-secondary);">Complete tracking of all reports and follow-ups in one secure location</p>
                    </div>
                    <div style="padding: 20px; border: 2px solid var(--border-color); border-radius: 10px;">
                        <h3 style="font-size: 1.2rem; color: var(--primary-color); margin-bottom: 10px;">User Management</h3>
                        <p style="color: var(--text-secondary);">Separate admin and user roles with appropriate access controls</p>
                    </div>
                </div>
            </div>
            
            <div style="background: #fef3c7; padding: 25px; border-radius: 12px; border-left: 4px solid var(--warning-color); margin-bottom: 40px;">
                <h3 style="font-size: 1.3rem; color: var(--text-primary); margin-bottom: 10px;"><i class="fas fa-exclamation-triangle text-warning"></i> Important Disclaimer</h3>
                <p style="font-size: 1rem; line-height: 1.8; color: var(--text-secondary);">
                    This system generates AI-powered medical reports for informational and educational purposes only. 
                    It should <strong>not</strong> be considered as a substitute for professional medical advice, diagnosis, 
                    or treatment. Always seek the advice of qualified healthcare professionals with any questions you may 
                    have regarding a medical condition.
                </p>
            </div>
            
            <div style="text-align: center; padding: 30px 0;">
                <h2 style="font-size: 1.8rem; color: var(--text-primary); margin-bottom: 20px;">Get Started Today</h2>
                <p style="font-size: 1.1rem; color: var(--text-secondary); margin-bottom: 25px;">
                    Experience the future of medical report generation
                </p>
                <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                    <?php if (!isLoggedIn()): ?>
                    <a href="register.php" class="btn btn-primary" data-testid="get-started-btn">Get Started</a>
                    <a href="login.php" class="btn btn-secondary" data-testid="login-btn-about">Login</a>
                    <?php else: ?>
                    <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-primary" data-testid="dashboard-btn">Go to Dashboard</a>
                    <a href="report_form.php" class="btn btn-secondary" data-testid="new-report-btn-about">Generate Report</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer" style="background: var(--text-primary); color: white; text-align: center; padding: 20px; margin-top: 60px;">
        <p>&copy; 2025 <?php echo SITE_NAME; ?>. All rights reserved.</p>
        <p style="margin-top: 10px; font-size: 0.9rem; opacity: 0.8;">
            Contact: chenigundkartik123@gmail.com | Phone: Kartik@957966
        </p>
    </footer>
</body>
</html>
