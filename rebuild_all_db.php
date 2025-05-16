<?php
/**
 * Database Rebuild Script
 *
 * This script completely rebuilds the database with all necessary tables and default data.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cvrs_db';

// Connect to MySQL server
$mysqli = new mysqli($db_host, $db_user, $db_pass);

// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Start output buffering
ob_start();

// Function to execute SQL and handle errors
function execute_sql($mysqli, $sql, $description) {
    if ($mysqli->query($sql)) {
        echo "<p>✅ $description</p>";
        return true;
    } else {
        echo "<p style='color: red;'>❌ $description: " . $mysqli->error . "</p>";
        return false;
    }
}

// Drop existing database if it exists
$sql = "DROP DATABASE IF EXISTS $db_name";
execute_sql($mysqli, $sql, "Drop existing database");

// Create new database
$sql = "CREATE DATABASE $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
execute_sql($mysqli, $sql, "Create new database");

// Select the database
$mysqli->select_db($db_name);

// Disable foreign key checks
$mysqli->query("SET FOREIGN_KEY_CHECKS = 0");

// Create account table
$sql = "CREATE TABLE account (
    account_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('admin', 'town_admin', 'kebele_admin', 'resident') NOT NULL,
    fname VARCHAR(50) NOT NULL,
    lname VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    town_id INT NULL,
    kebele_id INT NULL,
    last_login DATETIME NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
execute_sql($mysqli, $sql, "Create account table");

// Create towns table
$sql = "CREATE TABLE towns (
    town_id INT AUTO_INCREMENT PRIMARY KEY,
    town_name VARCHAR(100) NOT NULL,
    region VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
execute_sql($mysqli, $sql, "Create towns table");

// Create kebeles table
$sql = "CREATE TABLE kebeles (
    kebele_id INT AUTO_INCREMENT PRIMARY KEY,
    town_id INT NOT NULL,
    kebele_name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create kebeles table");

// Create persons table
$sql = "CREATE TABLE persons (
    person_id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NULL,
    fname VARCHAR(50) NOT NULL,
    lname VARCHAR(50) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    dob DATE NOT NULL,
    nationality VARCHAR(50) NOT NULL DEFAULT 'Ethiopian',
    id_number VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    town_id INT NULL,
    kebele_id INT NULL,
    status ENUM('active', 'deceased', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES account(account_id) ON DELETE SET NULL,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE SET NULL,
    FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE SET NULL
)";
execute_sql($mysqli, $sql, "Create persons table");

// Create birth_records table
$sql = "CREATE TABLE birth_records (
    birth_id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    father_id INT NULL,
    mother_id INT NULL,
    birth_date DATE NOT NULL,
    birth_place VARCHAR(100) NOT NULL,
    town_id INT NOT NULL,
    kebele_id INT NOT NULL,
    registration_date DATE NOT NULL,
    registered_by INT NOT NULL,
    status ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES persons(person_id) ON DELETE CASCADE,
    FOREIGN KEY (father_id) REFERENCES persons(person_id) ON DELETE SET NULL,
    FOREIGN KEY (mother_id) REFERENCES persons(person_id) ON DELETE SET NULL,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE,
    FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create birth_records table");

// Create death_records table
$sql = "CREATE TABLE death_records (
    death_id INT AUTO_INCREMENT PRIMARY KEY,
    person_id INT NOT NULL,
    death_date DATE NOT NULL,
    death_place VARCHAR(100) NOT NULL,
    death_cause VARCHAR(255),
    town_id INT NOT NULL,
    kebele_id INT NOT NULL,
    registration_date DATE NOT NULL,
    registered_by INT NOT NULL,
    status ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (person_id) REFERENCES persons(person_id) ON DELETE CASCADE,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE,
    FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create death_records table");

// Create marriage_records table
$sql = "CREATE TABLE marriage_records (
    marriage_id INT AUTO_INCREMENT PRIMARY KEY,
    husband_id INT NOT NULL,
    wife_id INT NOT NULL,
    marriage_date DATE NOT NULL,
    marriage_place VARCHAR(100) NOT NULL,
    town_id INT NOT NULL,
    kebele_id INT NOT NULL,
    registration_date DATE NOT NULL,
    registered_by INT NOT NULL,
    status ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (husband_id) REFERENCES persons(person_id) ON DELETE CASCADE,
    FOREIGN KEY (wife_id) REFERENCES persons(person_id) ON DELETE CASCADE,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE,
    FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create marriage_records table");

// Create divorce_records table
$sql = "CREATE TABLE divorce_records (
    divorce_id INT AUTO_INCREMENT PRIMARY KEY,
    marriage_id INT NOT NULL,
    divorce_date DATE NOT NULL,
    divorce_reason TEXT,
    town_id INT NOT NULL,
    kebele_id INT NOT NULL,
    registration_date DATE NOT NULL,
    registered_by INT NOT NULL,
    status ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (marriage_id) REFERENCES marriage_records(marriage_id) ON DELETE CASCADE,
    FOREIGN KEY (town_id) REFERENCES towns(town_id) ON DELETE CASCADE,
    FOREIGN KEY (kebele_id) REFERENCES kebeles(kebele_id) ON DELETE CASCADE,
    FOREIGN KEY (registered_by) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create divorce_records table");

// Create certificates table
$sql = "CREATE TABLE certificates (
    certificate_id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_type ENUM('birth', 'death', 'marriage', 'divorce') NOT NULL,
    record_id INT NOT NULL,
    certificate_number VARCHAR(50) NOT NULL UNIQUE,
    issue_date DATE NOT NULL,
    issued_by INT NOT NULL,
    issued_to INT NOT NULL,
    status ENUM('active', 'revoked', 'expired') DEFAULT 'active',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (issued_by) REFERENCES account(account_id) ON DELETE CASCADE,
    FOREIGN KEY (issued_to) REFERENCES persons(person_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create certificates table");

// Create login_attempts table
$sql = "CREATE TABLE login_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time DATETIME NOT NULL,
    success BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
execute_sql($mysqli, $sql, "Create login_attempts table");

// Create user_activity_log table
$sql = "CREATE TABLE user_activity_log (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity_type VARCHAR(50) NOT NULL,
    activity_details TEXT,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create user_activity_log table");

// Create audit_log table
$sql = "CREATE TABLE audit_log (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(50) NOT NULL,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES account(account_id) ON DELETE SET NULL
)";
execute_sql($mysqli, $sql, "Create audit_log table");

// Create password_reset_tokens table
$sql = "CREATE TABLE password_reset_tokens (
    token_id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    token VARCHAR(100) NOT NULL UNIQUE,
    expiry_date DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES account(account_id) ON DELETE CASCADE
)";
execute_sql($mysqli, $sql, "Create password_reset_tokens table");

// Create contact_messages table
$sql = "CREATE TABLE contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
execute_sql($mysqli, $sql, "Create contact_messages table");

// Create sessions table
$sql = "CREATE TABLE sessions (
    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
    session_data BLOB NOT NULL,
    last_activity INT UNSIGNED NOT NULL,
    INDEX idx_last_activity (last_activity)
)";
execute_sql($mysqli, $sql, "Create sessions table");

// Create system_images table
$sql = "CREATE TABLE system_images (
    image_id INT AUTO_INCREMENT PRIMARY KEY,
    image_type ENUM('logo', 'banner', 'signature', 'watermark', 'other') NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
execute_sql($mysqli, $sql, "Create system_images table");

// Insert default town
$sql = "INSERT INTO towns (town_name, region, description, status)
        VALUES ('Addis Ababa', 'Addis Ababa', 'Capital city of Ethiopia', 'active')";
execute_sql($mysqli, $sql, "Insert default town");

// Insert default kebele
$sql = "INSERT INTO kebeles (town_id, kebele_name, description, status)
        VALUES (1, 'Kebele 01', 'First kebele in Addis Ababa', 'active')";
execute_sql($mysqli, $sql, "Insert default kebele");

// Insert default admin account
$admin_password = password_hash('admin123', PASSWORD_BCRYPT);
$sql = "INSERT INTO account (username, password, user_type, fname, lname, email, is_active)
        VALUES ('admin', '$admin_password', 'admin', 'System', 'Administrator', 'admin@example.com', 1)";
execute_sql($mysqli, $sql, "Insert admin account");

// Insert town admin account
$town_password = password_hash('town123', PASSWORD_BCRYPT);
$sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, is_active)
        VALUES ('town_admin', '$town_password', 'town_admin', 'Town', 'Administrator', 'town@example.com', 1, 1)";
execute_sql($mysqli, $sql, "Insert town admin account");

// Insert kebele admin account
$kebele_password = password_hash('kebele123', PASSWORD_BCRYPT);
$sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, kebele_id, is_active)
        VALUES ('kebele_admin', '$kebele_password', 'kebele_admin', 'Kebele', 'Administrator', 'kebele@example.com', 1, 1, 1)";
execute_sql($mysqli, $sql, "Insert kebele admin account");

// Insert resident account
$resident_password = password_hash('resident123', PASSWORD_BCRYPT);
$sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, kebele_id, is_active)
        VALUES ('resident', '$resident_password', 'resident', 'Sample', 'Resident', 'resident@example.com', 1, 1, 1)";
execute_sql($mysqli, $sql, "Insert resident account");

// Re-enable foreign key checks
$mysqli->query("SET FOREIGN_KEY_CHECKS = 1");

// Get output buffer
$details = ob_get_clean();

// Close connection
$mysqli->close();

// Output results
echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Rebuild</title>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <link href='css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body {
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .details {
            max-height: 300px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            border: 1px solid #ddd;
        }
        .credentials-table {
            margin-top: 20px;
            width: 100%;
            border-collapse: collapse;
        }
        .credentials-table th, .credentials-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .credentials-table th {
            background-color: #f2f2f2;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>Database Rebuild Results</h1>

        <div class='success-message'>
            <h4>Database rebuilt successfully!</h4>
            <p>All tables have been created and default data has been inserted.</p>
        </div>

        <div class='details'>
            $details
        </div>

        <h3>Default Login Credentials</h3>
        <table class='credentials-table'>
            <thead>
                <tr>
                    <th>User Type</th>
                    <th>Username</th>
                    <th>Password</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Admin</td>
                    <td>admin</td>
                    <td>admin123</td>
                </tr>
                <tr>
                    <td>Town Admin</td>
                    <td>town_admin</td>
                    <td>town123</td>
                </tr>
                <tr>
                    <td>Kebele Admin</td>
                    <td>kebele_admin</td>
                    <td>kebele123</td>
                </tr>
                <tr>
                    <td>Resident</td>
                    <td>resident</td>
                    <td>resident123</td>
                </tr>
            </tbody>
        </table>

        <a href='login_page.php' class='btn'>Go to Login Page</a>
        <a href='index.php' class='btn' style='background-color: #6c757d;'>Go to Home Page</a>
    </div>
</body>
</html>";

// Create uploads directory if it doesn't exist
$uploads_dir = 'uploads';
if (!file_exists($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
}

// Create subdirectories for different types of uploads
$upload_subdirs = [
    'logos',
    'banners',
    'certificates',
    'photos',
    'documents',
    'temp'
];

foreach ($upload_subdirs as $subdir) {
    $full_path = $uploads_dir . '/' . $subdir;
    if (!file_exists($full_path)) {
        mkdir($full_path, 0755, true);
    }
}

// Create .htaccess file to protect sensitive files
$htaccess_content = "# Protect sensitive files
<FilesMatch '\.(sql|bak|config|env|log)$'>
    Order Allow,Deny
    Deny from all
</FilesMatch>

# Allow image files
<FilesMatch '\.(jpg|jpeg|png|gif|svg)$'>
    Order Deny,Allow
    Allow from all
</FilesMatch>

# Prevent directory listing
Options -Indexes";

$htaccess_file = $uploads_dir . '/.htaccess';
file_put_contents($htaccess_file, $htaccess_content);

// Create index.php file to prevent directory listing
$index_content = "<?php
// Silence is golden.
header('Location: ../index.php');
exit;
?>";

$index_file = $uploads_dir . '/index.php';
file_put_contents($index_file, $index_content);

// Create index.php files in each subdirectory
foreach ($upload_subdirs as $subdir) {
    $full_path = $uploads_dir . '/' . $subdir . '/index.php';
    file_put_contents($full_path, $index_content);
}
?>
