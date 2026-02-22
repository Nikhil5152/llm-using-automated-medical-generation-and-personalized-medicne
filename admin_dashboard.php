<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$conn = getDatabaseConnection();

// Get statistics
$total_users_query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'user'";
$total_reports_query = "SELECT COUNT(*) as count FROM medical_reports";
$total_patients_query = "SELECT COUNT(*) as count FROM patients";

$total_users = $conn->query($total_users_query)->fetch_assoc()['count'];
$total_reports = $conn->query($total_reports_query)->fetch_assoc()['count'];
$total_patients = $conn->query($total_patients_query)->fetch_assoc()['count'];

// Get all users
$users_query = "SELECT user_id, username, email, full_name, phone, created_at, last_login, status FROM users WHERE user_type = 'user' ORDER BY created_at DESC";
$users = $conn->query($users_query);

// Get recent reports
$reports_query = "
    SELECT mr.report_id, mr.generated_at, p.name, u.username 
    FROM medical_reports mr 
    JOIN patients p ON mr.patient_id = p.patient_id 
    JOIN users u ON mr.user_id = u.user_id 
    ORDER BY mr.generated_at DESC 
    LIMIT 10
";
$recent_reports = $conn->query($reports_query);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand"><?php echo SITE_NAME; ?> - Admin</div>
            <div class="nav-menu">
                <a href="admin_dashboard.php" class="nav-link active" data-testid="admin-dashboard-link">Dashboard</a>
                <a href="report_form.php" class="nav-link" data-testid="new-report-link">New Report</a>
                <span class="nav-user" data-testid="admin-name">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?> (Admin)
                </span>
                <a href="logout.php" class="nav-link" data-testid="logout-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container dashboard-container">
        <div class="dashboard-header">
            <h1 data-testid="admin-dashboard-title">Admin Dashboard</h1>
            <p class="dashboard-subtitle">System Overview and Management</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-content">
                    <div class="stat-value" data-testid="total-users"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value" data-testid="total-reports"><?php echo $total_reports; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-hospital-user"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value" data-testid="total-patients"><?php echo $total_patients; ?></div>
                    <div class="stat-label">Total Patients</div>
                </div>
            </div>
        </div>
        
        <div class="admin-section">
            <h2>Registered Users</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registered</th>
                            <th>Last Login</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody data-testid="users-table">
                        <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                            <td><span class="badge badge-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="admin-section">
            <h2>Recent Reports</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Patient Name</th>
                            <th>Generated By</th>
                            <th>Generated Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody data-testid="admin-reports-table">
                        <?php while ($report = $recent_reports->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $report['report_id']; ?></td>
                            <td><?php echo htmlspecialchars($report['name']); ?></td>
                            <td><?php echo htmlspecialchars($report['username']); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($report['generated_at'])); ?></td>
                            <td>
                                <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary" data-testid="view-report-btn">View</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>