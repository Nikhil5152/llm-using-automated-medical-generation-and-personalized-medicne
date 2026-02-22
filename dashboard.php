<?php
require_once 'config.php';
requireLogin();

// Prevent caching to ensure fresh data
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

$conn = getDatabaseConnection();

// Get user's report count
$stmt = $conn->prepare("SELECT COUNT(*) as report_count FROM medical_reports WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$report_count = $result->fetch_assoc()['report_count'];

// Get recent reports
$stmt = $conn->prepare("
    SELECT mr.report_id, mr.generated_at, p.name, p.age, p.gender 
    FROM medical_reports mr 
    JOIN patients p ON mr.patient_id = p.patient_id 
    WHERE mr.user_id = ? 
    ORDER BY mr.generated_at DESC 
    LIMIT 5
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$recent_reports = $stmt->get_result();

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link active" data-testid="dashboard-link">Dashboard</a>
                <a href="report_form.php" class="nav-link" data-testid="new-report-link">New Report</a>
                <a href="history.php" class="nav-link" data-testid="history-link">History</a>
                <span class="nav-user" data-testid="user-name">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </span>
                <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container dashboard-container">
        <div class="dashboard-header">
            <h1 data-testid="dashboard-title">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
            <p class="dashboard-subtitle">Manage your medical reports and patient data</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value" data-testid="report-count"><?php echo $report_count; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-medical-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $recent_reports->num_rows; ?></div>
                    <div class="stat-label">Recent Reports</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-hospital-user"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">Active</div>
                    <div class="stat-label">Account Status</div>
                </div>
            </div>
        </div>
        
        <div class="action-cards">
            <a href="report_form.php" class="action-card" data-testid="generate-report-card">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <h3>Generate New Report</h3>
                <p>Create a new medical report with AI-powered analysis</p>
            </a>
            <a href="history.php" class="action-card" data-testid="view-history-card">
                <div class="action-icon">
                    <i class="fas fa-history"></i>
                </div>
                <h3>View History</h3>
                <p>Access all your previous medical reports and follow-ups</p>
            </a>
        </div>
        
        <?php if ($recent_reports->num_rows > 0): ?>
        <div class="recent-reports-section">
            <h2>Recent Reports</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Patient Name</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Generated Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody data-testid="recent-reports-table">
                        <?php while ($report = $recent_reports->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $report['report_id']; ?></td>
                            <td><?php echo htmlspecialchars($report['name']); ?></td>
                            <td><?php echo $report['age']; ?></td>
                            <td><?php echo $report['gender']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($report['generated_at'])); ?></td>
                            <td>
                                <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary" data-testid="view-report-btn">View</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>