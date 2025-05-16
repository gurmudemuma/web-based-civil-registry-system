<?php
/**
 * Create Certificates Table
 * 
 * This script creates the certificates table if it doesn't exist.
 */

// Include system initialization
require_once '../includes/init.php';

// Check if user is logged in as admin
if (!isset($session) || !$session->isLoggedIn() || !$session->isAdmin()) {
    echo "Access denied. You must be logged in as an administrator.";
    exit;
}

// Check if certificates table exists
$sql = "SHOW TABLES LIKE 'certificates'";
$result = $db->query($sql);

if ($result && $result->rowCount() > 0) {
    echo "Certificates table already exists.<br>";
} else {
    // Create certificates table
    $sql = "CREATE TABLE `certificates` (
        `certificate_id` INT PRIMARY KEY AUTO_INCREMENT,
        `certificate_type` ENUM('Birth', 'Death', 'Marriage', 'Divorce') NOT NULL,
        `record_id` INT NOT NULL,
        `certificate_number` VARCHAR(50) UNIQUE NOT NULL,
        `issue_date` DATE NOT NULL,
        `expiry_date` DATE,
        `issued_by` INT NOT NULL,
        `issued_to` INT NOT NULL,
        `status` ENUM('Issued', 'Revoked', 'Expired') DEFAULT 'Issued',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (issued_by) REFERENCES account(account_id) ON DELETE RESTRICT,
        FOREIGN KEY (issued_to) REFERENCES persons(person_id) ON DELETE CASCADE
    )";
    
    try {
        $db->query($sql);
        echo "Certificates table created successfully.<br>";
    } catch (Exception $e) {
        echo "Error creating certificates table: " . $e->getMessage() . "<br>";
    }
}

// Check if we need to update the certificates table structure
$sql = "SHOW COLUMNS FROM `certificates` LIKE 'certificate_type'";
$result = $db->query($sql);
$column = $result->fetch(PDO::FETCH_ASSOC);

if ($column && $column['Type'] !== "enum('Birth','Death','Marriage','Divorce')") {
    // Update the certificate_type column
    $sql = "ALTER TABLE `certificates` MODIFY COLUMN `certificate_type` ENUM('Birth', 'Death', 'Marriage', 'Divorce') NOT NULL";
    
    try {
        $db->query($sql);
        echo "Certificate type column updated successfully.<br>";
    } catch (Exception $e) {
        echo "Error updating certificate type column: " . $e->getMessage() . "<br>";
    }
}

// Check if we need to add the status column
$sql = "SHOW COLUMNS FROM `certificates` LIKE 'status'";
$result = $db->query($sql);

if (!$result || $result->rowCount() === 0) {
    // Add status column
    $sql = "ALTER TABLE `certificates` ADD COLUMN `status` ENUM('Issued', 'Revoked', 'Expired') DEFAULT 'Issued' AFTER `issued_to`";
    
    try {
        $db->query($sql);
        echo "Status column added successfully.<br>";
    } catch (Exception $e) {
        echo "Error adding status column: " . $e->getMessage() . "<br>";
    }
}

// Check if we need to add the expiry_date column
$sql = "SHOW COLUMNS FROM `certificates` LIKE 'expiry_date'";
$result = $db->query($sql);

if (!$result || $result->rowCount() === 0) {
    // Add expiry_date column
    $sql = "ALTER TABLE `certificates` ADD COLUMN `expiry_date` DATE AFTER `issue_date`";
    
    try {
        $db->query($sql);
        echo "Expiry date column added successfully.<br>";
    } catch (Exception $e) {
        echo "Error adding expiry date column: " . $e->getMessage() . "<br>";
    }
}

echo "Certificate table check completed.<br>";
echo "<a href='../certificate_management.php'>Go to Certificate Management</a>";
?>
