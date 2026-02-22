<?php
require_once 'config.php';

$conn = getDatabaseConnection();

echo "<head><link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'></head>";
echo "<h1>All Users in Database</h1>";
$result = $conn->query("SELECT user_id, username, user_type, full_name FROM users ORDER BY user_id");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background:#333;color:white;'><th>User ID</th><th>Username</th><th>Password</th><th>Full Name</th><th>Type</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td><strong>{$row['username']}</strong></td>";
        
        // Show default passwords for test accounts
        $default_pwd = '';
        if ($row['username'] === 'admin') $default_pwd = 'admin123';
        elseif ($row['username'] === 'doctor1') $default_pwd = 'doctor123';
        elseif ($row['username'] === 'user1') $default_pwd = 'user123';
        elseif ($row['username'] === 'nurse1') $default_pwd = 'nurse123';
        
        echo "<td style='color:blue;'>{$default_pwd}</td>";
        echo "<td>{$row['full_name']}</td>";
        echo "<td>{$row['user_type']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><br>";
    echo "<h2><i class='fas fa-check-circle' style='color:green'></i> To Fix the Issue:</h2>";
    echo "<ol>";
    echo "<li>Go to: <a href='logout.php'><strong>Logout Page</strong></a></li>";
    echo "<li>Then login with one of the usernames above</li>";
    echo "<li>Then try generating a report again</li>";
    echo "</ol>";
} else {
    echo "<p style='color:red;'>No users found in database!</p>";
}

$conn->close();

echo "<br><p><strong>DELETE THIS FILE after testing!</strong></p>";
?>
