<?php
/**
 * Database Rebuild Script
 * 
 * This script completely rebuilds the database with a single button click.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cvrs_db';

// Initialize variables
$success = false;
$message = '';
$details = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rebuild_db'])) {
    // Connect to MySQL server (without database)
    $mysqli = new mysqli($db_host, $db_user, $db_pass);
    
    // Check connection
    if ($mysqli->connect_error) {
        $message = "Connection failed: " . $mysqli->connect_error;
    } else {
        try {
            // Start output buffering to capture details
            ob_start();
            
            // Drop existing database if it exists
            $sql = "DROP DATABASE IF EXISTS $db_name";
            if ($mysqli->query($sql)) {
                echo "Dropped existing database.<br>";
            } else {
                echo "Error dropping database: " . $mysqli->error . "<br>";
            }
            
            // Create new database
            $sql = "CREATE DATABASE $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            if ($mysqli->query($sql)) {
                echo "Created new database.<br>";
            } else {
                echo "Error creating database: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create database");
            }
            
            // Select the database
            $mysqli->select_db($db_name);
            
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
            if ($mysqli->query($sql)) {
                echo "Created account table.<br>";
            } else {
                echo "Error creating account table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create account table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created towns table.<br>";
            } else {
                echo "Error creating towns table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create towns table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created kebeles table.<br>";
            } else {
                echo "Error creating kebeles table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create kebeles table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created persons table.<br>";
            } else {
                echo "Error creating persons table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create persons table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created birth_records table.<br>";
            } else {
                echo "Error creating birth_records table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create birth_records table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created death_records table.<br>";
            } else {
                echo "Error creating death_records table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create death_records table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created marriage_records table.<br>";
            } else {
                echo "Error creating marriage_records table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create marriage_records table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created divorce_records table.<br>";
            } else {
                echo "Error creating divorce_records table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create divorce_records table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created certificates table.<br>";
            } else {
                echo "Error creating certificates table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create certificates table");
            }
            
            // Create login_attempts table
            $sql = "CREATE TABLE login_attempts (
                attempt_id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                attempt_time DATETIME NOT NULL,
                success BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            if ($mysqli->query($sql)) {
                echo "Created login_attempts table.<br>";
            } else {
                echo "Error creating login_attempts table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create login_attempts table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created user_activity_log table.<br>";
            } else {
                echo "Error creating user_activity_log table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create user_activity_log table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created audit_log table.<br>";
            } else {
                echo "Error creating audit_log table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create audit_log table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created password_reset_tokens table.<br>";
            } else {
                echo "Error creating password_reset_tokens table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create password_reset_tokens table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created contact_messages table.<br>";
            } else {
                echo "Error creating contact_messages table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create contact_messages table");
            }
            
            // Create sessions table
            $sql = "CREATE TABLE sessions (
                session_id VARCHAR(128) NOT NULL PRIMARY KEY,
                session_data BLOB NOT NULL,
                last_activity INT UNSIGNED NOT NULL,
                INDEX idx_last_activity (last_activity)
            )";
            if ($mysqli->query($sql)) {
                echo "Created sessions table.<br>";
            } else {
                echo "Error creating sessions table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create sessions table");
            }
            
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
            if ($mysqli->query($sql)) {
                echo "Created system_images table.<br>";
            } else {
                echo "Error creating system_images table: " . $mysqli->error . "<br>";
                throw new Exception("Failed to create system_images table");
            }
            
            // Insert default town
            $sql = "INSERT INTO towns (town_name, region, description, status) 
                    VALUES ('Addis Ababa', 'Addis Ababa', 'Capital city of Ethiopia', 'active')";
            if ($mysqli->query($sql)) {
                echo "Inserted default town.<br>";
            } else {
                echo "Error inserting default town: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert default town");
            }
            
            // Insert default kebele
            $sql = "INSERT INTO kebeles (town_id, kebele_name, description, status) 
                    VALUES (1, 'Kebele 01', 'First kebele in Addis Ababa', 'active')";
            if ($mysqli->query($sql)) {
                echo "Inserted default kebele.<br>";
            } else {
                echo "Error inserting default kebele: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert default kebele");
            }
            
            // Insert default admin account
            $admin_password = password_hash('admin123', PASSWORD_BCRYPT);
            $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, is_active) 
                    VALUES ('admin', '$admin_password', 'admin', 'System', 'Administrator', 'admin@example.com', 1)";
            if ($mysqli->query($sql)) {
                echo "Inserted admin account.<br>";
            } else {
                echo "Error inserting admin account: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert admin account");
            }
            
            // Insert town admin account
            $town_password = password_hash('town123', PASSWORD_BCRYPT);
            $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, is_active) 
                    VALUES ('town_admin', '$town_password', 'town_admin', 'Town', 'Administrator', 'town@example.com', 1, 1)";
            if ($mysqli->query($sql)) {
                echo "Inserted town admin account.<br>";
            } else {
                echo "Error inserting town admin account: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert town admin account");
            }
            
            // Insert kebele admin account
            $kebele_password = password_hash('kebele123', PASSWORD_BCRYPT);
            $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, kebele_id, is_active) 
                    VALUES ('kebele_admin', '$kebele_password', 'kebele_admin', 'Kebele', 'Administrator', 'kebele@example.com', 1, 1, 1)";
            if ($mysqli->query($sql)) {
                echo "Inserted kebele admin account.<br>";
            } else {
                echo "Error inserting kebele admin account: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert kebele admin account");
            }
            
            // Insert resident account
            $resident_password = password_hash('resident123', PASSWORD_BCRYPT);
            $sql = "INSERT INTO account (username, password, user_type, fname, lname, email, town_id, kebele_id, is_active) 
                    VALUES ('resident', '$resident_password', 'resident', 'Sample', 'Resident', 'resident@example.com', 1, 1, 1)";
            if ($mysqli->query($sql)) {
                echo "Inserted resident account.<br>";
            } else {
                echo "Error inserting resident account: " . $mysqli->error . "<br>";
                throw new Exception("Failed to insert resident account");
            }
            
            // Get output buffer
            $details = ob_get_clean();
            
            $success = true;
            $message = "Database rebuilt successfully!";
            
        } catch (Exception $e) {
            $details = ob_get_clean();
            $message = "Error: " . $e->getMessage();
        }
        
        // Close connection
        $mysqli->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Rebuild</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container {
            max-width: 800px;
            margin: 50px auto;
        }
        .card {
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .details {
            max-height: 300px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .warning {
            color: red;
            font-weight: bold;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">Database Rebuild</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($details)): ?>
                    <div class="details">
                        <?php echo $details; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-info mt-3">
                        <h4>Default Login Credentials</h4>
                        <table class="table table-bordered">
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
                        <a href="login_page.php" class="btn btn-primary">Go to Login Page</a>
                    </div>
                <?php else: ?>
                    <div class="warning">
                        WARNING: This will completely erase the existing database and create a new one. All data will be lost!
                    </div>
                    
                    <form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                        <button type="submit" name="rebuild_db" class="btn btn-danger">Rebuild Database</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
