<?php
require_once 'config.php';
requireLogin();

// Prevent caching to ensure fresh data
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

$conn = getDatabaseConnection();

// Get all reports for the user
$stmt = $conn->prepare("
    SELECT mr.report_id, mr.generated_at, p.name, p.age, p.gender 
    FROM medical_reports mr 
    JOIN patients p ON mr.patient_id = p.patient_id 
    WHERE mr.user_id = ? 
    ORDER BY mr.generated_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$reports = $stmt->get_result();

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report History - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?></div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link" data-testid="dashboard-link">Dashboard</a>
                <a href="report_form.php" class="nav-link" data-testid="new-report-link">New Report</a>
                <a href="history.php" class="nav-link active" data-testid="history-link">History</a>
                <span class="nav-user" data-testid="user-name">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </span>
                <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1 data-testid="history-title">Report History</h1>
            <p class="page-subtitle">View all your previous medical reports and follow-ups</p>
        </div>
        
        <?php if ($reports->num_rows > 0): ?>
        <div class="history-grid" data-testid="history-grid">
            <?php while ($report = $reports->fetch_assoc()): ?>
            <div class="history-card">
                <div class="history-card-header">
                    <h3>Report #<?php echo $report['report_id']; ?></h3>
                    <span class="report-date"><?php echo date('M d, Y', strtotime($report['generated_at'])); ?></span>
                </div>
                <div class="history-card-body">
                    <div class="patient-summary">
                        <p><strong>Patient:</strong> <?php echo htmlspecialchars($report['name']); ?></p>
                        <p><strong>Age:</strong> <?php echo $report['age']; ?> years</p>
                        <p><strong>Gender:</strong> <?php echo $report['gender']; ?></p>
                        <p><strong>Generated:</strong> <?php echo date('F d, Y - H:i A', strtotime($report['generated_at'])); ?></p>
                    </div>
                </div>
                <div class="history-card-footer">
                    <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-primary" data-testid="view-history-report-btn">View Full Report</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state" data-testid="empty-history">
            <div class="empty-icon"><i class="fas fa-clipboard-list"></i></div>
            <h2>No Reports Yet</h2>
            <p>You haven't generated any medical reports yet.</p>
            <a href="report_form.php" class="btn btn-primary" data-testid="create-first-report-btn">Create Your First Report</a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>