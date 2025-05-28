<?php
/**
 * Add Sample Data Script
 *
 * This script adds sample data to the database for testing purposes.
 */

// Include system initialization
require_once 'includes/init.php';
require_once 'db_helper.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to output messages
function output_message($message, $is_error = false) {
    echo '<div style="padding: 10px; margin: 10px 0; border-radius: 5px; ' .
         ($is_error ? 'background-color: #ffdddd; color: #990000;' : 'background-color: #ddffdd; color: #009900;') .
         '">' . $message . '</div>';
}

// Start HTML output
echo '<!DOCTYPE html>
<html>
<head>
    <title>Add Sample Data</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        .section { margin-bottom: 30px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .section h2 { margin-top: 0; }
    </style>
</head>
<body>
    <h1>Add Sample Data</h1>';

try {
    // Check database connection
    if (!$db) {
        throw new Exception("Database connection not available");
    }

    output_message("Database connection successful");

    // Begin transaction
    $db->beginTransaction();

    // 1. Add Town
    echo '<div class="section"><h2>1. Adding Town</h2>';

    // Create towns table if it doesn't exist
    if (create_towns_table($db)) {
        output_message("Ensured towns table exists");
    } else {
        throw new Exception("Failed to create towns table");
    }

    // Check if town already exists
    $sql = "SELECT * FROM towns WHERE town_name = 'Addis Ababa'";
    $town = $db->getRecord($sql);

    if ($town) {
        output_message("Town 'Addis Ababa' already exists with ID: " . $town['town_id']);
        $town_id = $town['town_id'];
    } else {
        // Insert town using helper function
        $town_id = add_town($db, 'Addis Ababa', 'Addis Ababa', 'Central', 'Active');

        if ($town_id) {
            output_message("Town 'Addis Ababa' added successfully with ID: $town_id");
        } else {
            // Try direct SQL as a fallback
            $direct_sql = "INSERT INTO towns (town_name, region, zone, status, created_at)
                           VALUES ('Addis Ababa', 'Addis Ababa', 'Central', 'Active', NOW())";
            $result = $db->query($direct_sql);

            if ($result) {
                $town_id = $db->lastInsertId();
                output_message("Town 'Addis Ababa' added successfully with ID: $town_id using direct SQL");
            } else {
                throw new Exception("Failed to add town");
            }
        }
    }

    echo '</div>';

    // 2. Add Kebele
    echo '<div class="section"><h2>2. Adding Kebele</h2>';

    // Create kebeles table if it doesn't exist
    if (create_kebeles_table($db)) {
        output_message("Ensured kebeles table exists");
    } else {
        throw new Exception("Failed to create kebeles table");
    }

    // Check if kebele already exists
    $sql = "SELECT * FROM kebeles WHERE kebele_name = 'Bole' AND town_id = ?";
    $kebele = $db->getRecord($sql, [$town_id]);

    if ($kebele) {
        output_message("Kebele 'Bole' already exists with ID: " . $kebele['kebele_id']);
        $kebele_id = $kebele['kebele_id'];
    } else {
        // Debug: Show town ID
        output_message("Using town ID: $town_id for kebele creation");

        // Check if town exists
        $town_check = $db->getRecord("SELECT * FROM towns WHERE town_id = ?", [$town_id]);
        if (!$town_check) {
            throw new Exception("Town with ID $town_id does not exist. Cannot add kebele.");
        }

        // Insert kebele using helper function
        $kebele_id = add_kebele($db, 'Bole', $town_id, 'BL001', 'Bole is a kebele in Addis Ababa', 'Active');

        if ($kebele_id) {
            output_message("Kebele 'Bole' added successfully with ID: $kebele_id");
        } else {
            // Try direct SQL as a fallback
            $direct_sql = "INSERT INTO kebeles (kebele_name, kebele_code, town_id, description, status, created_at)
                           VALUES ('Bole', 'BL001', $town_id, 'Bole is a kebele in Addis Ababa', 'Active', NOW())";
            output_message("Trying direct SQL: $direct_sql");
            $result = $db->query($direct_sql);

            if ($result) {
                // Get the last insert ID
                $last_id_sql = "SELECT LAST_INSERT_ID() as last_id";
                $last_id_result = $db->getRecord($last_id_sql);
                $kebele_id = $last_id_result ? $last_id_result['last_id'] : 0;

                if ($kebele_id) {
                    output_message("Kebele 'Bole' added successfully with ID: $kebele_id using direct SQL");
                } else {
                    // Try to get the kebele ID by querying for it
                    $kebele_sql = "SELECT kebele_id FROM kebeles WHERE kebele_name = 'Bole' AND town_id = ?";
                    $kebele_result = $db->getRecord($kebele_sql, [$town_id]);

                    if ($kebele_result) {
                        $kebele_id = $kebele_result['kebele_id'];
                        output_message("Found Kebele 'Bole' with ID: $kebele_id after insertion");
                    } else {
                        throw new Exception("Failed to get kebele ID after insertion");
                    }
                }
            } else {
                throw new Exception("Failed to add kebele with direct SQL");
            }
        }
    }

    echo '</div>';

    // 3. Add Admin User
    echo '<div class="section"><h2>3. Adding Admin User</h2>';

    // Check if account table exists
    $tables_sql = "SHOW TABLES LIKE 'account'";
    $tables_result = $db->query($tables_sql);
    $account_table_exists = ($tables_result && $tables_result->rowCount() > 0);

    if (!$account_table_exists) {
        // Create account table
        $create_account_sql = "CREATE TABLE IF NOT EXISTS account (
            account_id INT(11) NOT NULL AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL,
            password VARCHAR(255) NOT NULL,
            user_type ENUM('admin', 'town_admin', 'kebele_admin', 'resident') NOT NULL,
            fname VARCHAR(100) NOT NULL,
            lname VARCHAR(100) NOT NULL,
            email VARCHAR(100) DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            kebele_id INT(11) DEFAULT NULL,
            town_id INT(11) DEFAULT NULL,
            status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
            created_by INT(11) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (account_id),
            UNIQUE KEY username (username),
            KEY kebele_id (kebele_id),
            KEY town_id (town_id),
            CONSTRAINT account_kebele_id_fk FOREIGN KEY (kebele_id) REFERENCES kebeles (kebele_id) ON DELETE SET NULL,
            CONSTRAINT account_town_id_fk FOREIGN KEY (town_id) REFERENCES towns (town_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $db->query($create_account_sql);
        output_message("Created account table");
    }

    // Check if admin user already exists
    $sql = "SELECT * FROM account WHERE username = 'admin'";
    $admin = $db->getRecord($sql);

    if ($admin) {
        output_message("Admin user already exists with ID: " . $admin['account_id']);
        $admin_id = $admin['account_id'];
    } else {
        // Insert admin user
        $admin_data = [
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'user_type' => 'admin',
            'fname' => 'System',
            'lname' => 'Administrator',
            'email' => 'admin@example.com',
            'phone' => '+251911234567',
            'status' => 'Active',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $admin_id = $db->insert('account', $admin_data);

        if ($admin_id) {
            output_message("Admin user added successfully with ID: $admin_id");
        } else {
            throw new Exception("Failed to add admin user");
        }
    }

    echo '</div>';

    // 4. Add Kebele Admin User
    echo '<div class="section"><h2>4. Adding Kebele Admin User</h2>';

    // Check if kebele admin user already exists
    $sql = "SELECT * FROM account WHERE username = 'kebele_admin' AND kebele_id = ?";
    $kebele_admin = $db->getRecord($sql, [$kebele_id]);

    if ($kebele_admin) {
        output_message("Kebele admin user already exists with ID: " . $kebele_admin['account_id']);
        $kebele_admin_id = $kebele_admin['account_id'];
    } else {
        // Insert kebele admin user
        $kebele_admin_data = [
            'username' => 'kebele_admin',
            'password' => password_hash('kebele123', PASSWORD_DEFAULT),
            'user_type' => 'kebele_admin',
            'fname' => 'Kebele',
            'lname' => 'Administrator',
            'email' => 'kebele@example.com',
            'phone' => '+251922345678',
            'kebele_id' => $kebele_id,
            'town_id' => $town_id,
            'status' => 'Active',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $kebele_admin_id = $db->insert('account', $kebele_admin_data);

        if ($kebele_admin_id) {
            output_message("Kebele admin user added successfully with ID: $kebele_admin_id");
        } else {
            throw new Exception("Failed to add kebele admin user");
        }
    }

    echo '</div>';

    // 5. Add Sample Resident
    echo '<div class="section"><h2>5. Adding Sample Resident</h2>';

    // Check if residentregistration table exists
    $tables_sql = "SHOW TABLES LIKE 'residentregistration'";
    $tables_result = $db->query($tables_sql);
    $resident_table_exists = ($tables_result && $tables_result->rowCount() > 0);

    if (!$resident_table_exists) {
        // Create residentregistration table
        $create_resident_sql = "CREATE TABLE IF NOT EXISTS residentregistration (
            id INT(11) NOT NULL AUTO_INCREMENT,
            resident_id VARCHAR(20) NOT NULL,
            fname VARCHAR(100) NOT NULL,
            mname VARCHAR(100) NOT NULL,
            lname VARCHAR(100) NOT NULL,
            sex ENUM('Male', 'Female') NOT NULL,
            house_no VARCHAR(50) NOT NULL,
            age INT(11) NOT NULL,
            educational_status VARCHAR(100) NOT NULL,
            occupation VARCHAR(100) NOT NULL,
            religion VARCHAR(100) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            photo VARCHAR(255) DEFAULT NULL,
            kebele_no INT(11) NOT NULL,
            status ENUM('alive', 'deceased') DEFAULT 'alive',
            registration_date DATE NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY resident_id (resident_id),
            KEY kebele_no (kebele_no),
            CONSTRAINT resident_kebele_fk FOREIGN KEY (kebele_no) REFERENCES kebeles (kebele_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $db->query($create_resident_sql);
        output_message("Created residentregistration table");
    }

    // Check if sample resident already exists
    $sql = "SELECT * FROM residentregistration WHERE fname = 'John' AND lname = 'Doe'";
    $resident = $db->getRecord($sql);

    if ($resident) {
        output_message("Sample resident already exists with ID: " . $resident['resident_id']);
        $resident_id = $resident['resident_id'];
    } else {
        // Generate resident ID
        $year = date('y');
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(resident_id, '/', 1) AS UNSIGNED)) as max_id
                FROM residentregistration
                WHERE resident_id LIKE 'RES%'";
        $result = $db->getRecord($sql);
        $next_id = ($result && isset($result['max_id'])) ? ($result['max_id'] + 1) : 1;
        $resident_id = 'RES' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

        // Insert sample resident
        $resident_data = [
            'resident_id' => $resident_id,
            'fname' => 'John',
            'mname' => 'Michael',
            'lname' => 'Doe',
            'sex' => 'Male',
            'house_no' => 'B123',
            'age' => 35,
            'educational_status' => 'Bachelor Degree',
            'occupation' => 'Software Engineer',
            'religion' => 'Orthodox',
            'phone' => '+251933456789',
            'kebele_no' => $kebele_id,
            'status' => 'alive',
            'registration_date' => date('Y-m-d')
        ];

        $result = $db->insert('residentregistration', $resident_data);

        if ($result) {
            output_message("Sample resident added successfully with ID: $resident_id");
        } else {
            throw new Exception("Failed to add sample resident");
        }
    }

    echo '</div>';

    // 6. Add Sample Resident's Wife
    echo '<div class="section"><h2>6. Adding Sample Resident\'s Wife</h2>';

    // Check if sample resident's wife already exists
    $sql = "SELECT * FROM residentregistration WHERE fname = 'Jane' AND lname = 'Doe'";
    $wife = $db->getRecord($sql);

    if ($wife) {
        output_message("Sample resident's wife already exists with ID: " . $wife['resident_id']);
        $wife_id = $wife['resident_id'];
    } else {
        // Generate resident ID
        $year = date('y');
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(resident_id, '/', 1) AS UNSIGNED)) as max_id
                FROM residentregistration
                WHERE resident_id LIKE 'RES%'";
        $result = $db->getRecord($sql);
        $next_id = ($result['max_id'] ?? 0) + 1;
        $wife_id = 'RES' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

        // Insert sample resident's wife
        $wife_data = [
            'resident_id' => $wife_id,
            'fname' => 'Jane',
            'mname' => 'Sarah',
            'lname' => 'Doe',
            'sex' => 'Female',
            'house_no' => 'B123',
            'age' => 32,
            'educational_status' => 'Master Degree',
            'occupation' => 'Teacher',
            'religion' => 'Orthodox',
            'phone' => '+251944567890',
            'kebele_no' => $kebele_id,
            'status' => 'alive',
            'registration_date' => date('Y-m-d')
        ];

        $result = $db->insert('residentregistration', $wife_data);

        if ($result) {
            output_message("Sample resident's wife added successfully with ID: $wife_id");
        } else {
            throw new Exception("Failed to add sample resident's wife");
        }
    }

    echo '</div>';

    // Commit transaction
    $db->commit();

    output_message("All sample data added successfully!");

} catch (Exception $e) {
    // Rollback transaction
    if (isset($db) && $db) {
        $db->rollback();
    }

    output_message("Error: " . $e->getMessage(), true);
}

// End HTML output
echo '</body></html>';
?>
