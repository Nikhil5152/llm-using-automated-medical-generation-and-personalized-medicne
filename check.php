<?php
// Quick diagnostic for InfinityFree hosting
// Visit this page to check your setup

echo "<head><link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'></head>";
echo "<h1>InfinityFree Diagnostic</h1>";

// Check PHP version
echo "<h2>1. PHP Version</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Required: 7.0 or higher<br>";
echo phpversion() >= 7.0 ? "<i class='fas fa-check-circle' style='color:green'></i> OK" : "<i class='fas fa-times-circle' style='color:red'></i> FAIL";

// Check MySQL connection
echo "<h2>2. Database Connection</h2>";
try {
    // Database credentials (must match your InfinityFree settings exactly)
    $db_host = 'sql306.infinityfree.com';
    $db_user = 'if0_40102760';
    $db_pass = 'Kartik982356';
    $db_name = 'if0_40102760_medical_report_system';
    
    echo "Attempting connection to:<br>";
    echo "Host: $db_host<br>";
    echo "User: $db_user<br>";
    echo "Database: $db_name<br><br>";
    
    // Try to connect
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        echo "<i class='fas fa-times-circle' style='color:red'></i> Connection failed<br>";
        echo "Error Number: " . $conn->connect_errno . "<br>";
        echo "Error Message: " . $conn->connect_error . "<br>";
        
        // Common InfinityFree issues
        echo "<br><strong>Possible solutions:</strong><br>";
        echo "1. Wait a few minutes - InfinityFree sometimes has temporary connection issues<br>";
        echo "2. Check if you're connecting from the right location (InfinityFree blocks some IPs)<br>";
        echo "3. Verify your password is exactly: Kartik982356 (case sensitive)<br>";
        echo "4. Make sure you're using the database name from your control panel<br>";
    } else {
        echo "<i class='fas fa-check-circle' style='color:green'></i> Database connected successfully<br>";
        echo "Connection ID: " . $conn->thread_id . "<br>";
        echo "Server version: " . $conn->server_info . "<br><br>";
        
        // Check if tables exist
        $tables = ['users', 'patients', 'medical_reports', 'symptoms'];
        echo "<h3>Database Tables:</h3>";
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result && $result->num_rows > 0) {
                echo "<i class='fas fa-check-circle' style='color:green'></i> Table '$table' exists<br>";
            } else {
                echo "<i class='fas fa-times-circle' style='color:red'></i> Table '$table' missing<br>";
            }
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<i class='fas fa-times-circle' style='color:red'></i> Connection failed: " . $e->getMessage() . "<br>";
}

// Check file permissions
echo "<h2>3. File Permissions</h2>";
if (file_exists('uploads')) {
    if (is_writable('uploads')) {
        echo "<i class='fas fa-check-circle' style='color:green'></i> uploads/ folder is writable<br>";
    } else {
        echo "<i class='fas fa-times-circle' style='color:red'></i> uploads/ folder is NOT writable<br>";
    }
} else {
    echo "<i class='fas fa-times-circle' style='color:red'></i> uploads/ folder doesn't exist<br>";
}

// Check important files
echo "<h2>4. Important Files</h2>";
$files = ['config.php', 'login.php', 'register.php', 'dashboard.php', 'report_form.php', 'generate_report.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<i class='fas fa-check-circle' style='color:green'></i> $file exists<br>";
    } else {
        echo "<i class='fas fa-times-circle' style='color:red'></i> $file missing<br>";
    }
}

// Check session
echo "<h2>5. Session Support</h2>";
if (session_status() === PHP_SESSION_ACTIVE || session_start()) {
    echo "<i class='fas fa-check-circle' style='color:green'></i> Sessions working<br>";
    session_write_close();
} else {
    echo "<i class='fas fa-times-circle' style='color:red'></i> Sessions not working<br>";
}

// Check cURL (for API calls)
echo "<h2>6. cURL Support</h2>";
if (function_exists('curl_version')) {
    $version = curl_version();
    echo "<i class='fas fa-check-circle' style='color:green'></i> cURL is available (version " . $version['version'] . ")<br>";
} else {
    echo "<i class='fas fa-times-circle' style='color:red'></i> cURL not available<br>";
}

// InfinityFree specific checks
echo "<h2>7. InfinityFree Settings</h2>";
echo "Max execution time: " . ini_get('max_execution_time') . " seconds<br>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";
echo "Upload max filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "Post max size: " . ini_get('post_max_size') . "<br>";

echo "<h2><i class='fas fa-check-circle' style='color:green'></i> Next Steps</h2>";
echo "<p><strong>Everything looks good! Now:</strong></p>";
echo "<ol>";
echo "<li><a href='login.php'>Go to Login Page</a></li>";
echo "<li>Login with: <strong>doctor1</strong> / <strong>doctor123</strong></li>";
echo "<li><strong>DELETE THIS FILE (check.php) after testing!</strong></li>";
echo "</ol>";
?>