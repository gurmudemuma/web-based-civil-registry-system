<?php
/**
 * Database Helper Functions
 * 
 * This file provides helper functions for database operations.
 */

// Function to create the towns table if it doesn't exist
function create_towns_table($db) {
    $create_towns_sql = "CREATE TABLE IF NOT EXISTS towns (
        town_id INT(11) NOT NULL AUTO_INCREMENT,
        town_name VARCHAR(100) NOT NULL,
        region VARCHAR(100) DEFAULT NULL,
        zone VARCHAR(100) DEFAULT NULL,
        status ENUM('Active', 'Inactive') DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (town_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_towns_sql);
    return $result !== false;
}

// Function to create the kebeles table if it doesn't exist
function create_kebeles_table($db) {
    $create_kebeles_sql = "CREATE TABLE IF NOT EXISTS kebeles (
        kebele_id INT(11) NOT NULL AUTO_INCREMENT,
        kebele_name VARCHAR(100) NOT NULL,
        kebele_code VARCHAR(20) DEFAULT NULL,
        town_id INT(11) NOT NULL,
        description TEXT DEFAULT NULL,
        status ENUM('Active', 'Inactive') DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (kebele_id),
        KEY town_id (town_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_kebeles_sql);
    return $result !== false;
}

// Function to create the account table if it doesn't exist
function create_account_table($db) {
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
        UNIQUE KEY username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_account_sql);
    return $result !== false;
}

// Function to create the residentregistration table if it doesn't exist
function create_residentregistration_table($db) {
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
        UNIQUE KEY resident_id (resident_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_resident_sql);
    return $result !== false;
}

// Function to create the birth_records table if it doesn't exist
function create_birth_records_table($db) {
    $create_birth_records_sql = "CREATE TABLE IF NOT EXISTS birth_records (
        id INT(11) NOT NULL AUTO_INCREMENT,
        child_id VARCHAR(20) NOT NULL,
        fname VARCHAR(100) NOT NULL,
        mname VARCHAR(100) NOT NULL,
        lname VARCHAR(100) NOT NULL,
        gender ENUM('Male', 'Female') NOT NULL,
        place_of_birth VARCHAR(255) NOT NULL,
        birth_weight DECIMAL(5,2) NOT NULL,
        mother_name VARCHAR(255) NOT NULL,
        family_religion VARCHAR(100) NOT NULL,
        father_occupation VARCHAR(100) NOT NULL,
        mother_occupation VARCHAR(100) NOT NULL,
        mother_age INT(11) NOT NULL,
        father_age INT(11) NOT NULL,
        family_phone VARCHAR(20) DEFAULT NULL,
        photo VARCHAR(255) DEFAULT NULL,
        kebele_id INT(11) NOT NULL,
        town_id INT(11) NOT NULL,
        registered_by INT(11) NOT NULL,
        registration_date DATETIME NOT NULL,
        status ENUM('Pending', 'Verified', 'Approved', 'Rejected') DEFAULT 'Pending',
        verified_by INT(11) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        approved_by INT(11) DEFAULT NULL,
        approved_at DATETIME DEFAULT NULL,
        rejected_by INT(11) DEFAULT NULL,
        rejected_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY child_id (child_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_birth_records_sql);
    return $result !== false;
}

// Function to create the persons table if it doesn't exist
function create_persons_table($db) {
    $create_persons_sql = "CREATE TABLE IF NOT EXISTS persons (
        person_id INT(11) NOT NULL AUTO_INCREMENT,
        fname VARCHAR(100) NOT NULL,
        mname VARCHAR(100) NOT NULL,
        lname VARCHAR(100) NOT NULL,
        gender ENUM('Male', 'Female') NOT NULL,
        date_of_birth DATE DEFAULT NULL,
        marital_status ENUM('single', 'married', 'divorced', 'widowed') DEFAULT 'single',
        kebele_id INT(11) NOT NULL,
        status ENUM('active', 'deceased', 'inactive') DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        updated_by INT(11) DEFAULT NULL,
        PRIMARY KEY (person_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_persons_sql);
    return $result !== false;
}

// Function to create the marriage_records table if it doesn't exist
function create_marriage_records_table($db) {
    $create_marriage_records_sql = "CREATE TABLE IF NOT EXISTS marriage_records (
        marriage_id INT(11) NOT NULL AUTO_INCREMENT,
        registration_number VARCHAR(20) NOT NULL,
        husband_id INT(11) NOT NULL,
        wife_id INT(11) NOT NULL,
        marriage_date DATE NOT NULL,
        marriage_place VARCHAR(255) NOT NULL,
        witness1_name VARCHAR(255) NOT NULL,
        witness1_address VARCHAR(255) NOT NULL,
        witness2_name VARCHAR(255) NOT NULL,
        witness2_address VARCHAR(255) NOT NULL,
        kebele_id INT(11) NOT NULL,
        notes TEXT DEFAULT NULL,
        status ENUM('pending', 'verified', 'approved', 'rejected', 'divorced') DEFAULT 'pending',
        registered_by INT(11) NOT NULL,
        registered_at DATETIME NOT NULL,
        verified_by INT(11) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        approved_by INT(11) DEFAULT NULL,
        approved_at DATETIME DEFAULT NULL,
        rejected_by INT(11) DEFAULT NULL,
        rejected_at DATETIME DEFAULT NULL,
        updated_at DATETIME DEFAULT NULL,
        updated_by INT(11) DEFAULT NULL,
        PRIMARY KEY (marriage_id),
        UNIQUE KEY registration_number (registration_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_marriage_records_sql);
    return $result !== false;
}

// Function to create the divorce_records table if it doesn't exist
function create_divorce_records_table($db) {
    $create_divorce_records_sql = "CREATE TABLE IF NOT EXISTS divorce_records (
        divorce_id INT(11) NOT NULL AUTO_INCREMENT,
        registration_number VARCHAR(20) NOT NULL,
        marriage_id INT(11) NOT NULL,
        divorce_date DATE NOT NULL,
        divorce_reason TEXT NOT NULL,
        court_name VARCHAR(255) NOT NULL,
        court_case_number VARCHAR(100) NOT NULL,
        kebele_id INT(11) NOT NULL,
        notes TEXT DEFAULT NULL,
        status ENUM('pending', 'verified', 'approved', 'rejected') DEFAULT 'pending',
        registered_by INT(11) NOT NULL,
        registered_at DATETIME NOT NULL,
        verified_by INT(11) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        approved_by INT(11) DEFAULT NULL,
        approved_at DATETIME DEFAULT NULL,
        rejected_by INT(11) DEFAULT NULL,
        rejected_at DATETIME DEFAULT NULL,
        updated_at DATETIME DEFAULT NULL,
        updated_by INT(11) DEFAULT NULL,
        PRIMARY KEY (divorce_id),
        UNIQUE KEY registration_number (registration_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_divorce_records_sql);
    return $result !== false;
}

// Function to create the death_records table if it doesn't exist
function create_death_records_table($db) {
    $create_death_records_sql = "CREATE TABLE IF NOT EXISTS death_records (
        death_id INT(11) NOT NULL AUTO_INCREMENT,
        registration_number VARCHAR(20) NOT NULL,
        person_id INT(11) NOT NULL,
        date_of_death DATE NOT NULL,
        place_of_death VARCHAR(255) NOT NULL,
        cause_of_death VARCHAR(255) NOT NULL,
        informant_name VARCHAR(255) NOT NULL,
        informant_relationship VARCHAR(100) NOT NULL,
        kebele_id INT(11) NOT NULL,
        notes TEXT DEFAULT NULL,
        status ENUM('pending', 'verified', 'approved', 'rejected') DEFAULT 'pending',
        registered_by INT(11) NOT NULL,
        registered_at DATETIME NOT NULL,
        verified_by INT(11) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        approved_by INT(11) DEFAULT NULL,
        approved_at DATETIME DEFAULT NULL,
        rejected_by INT(11) DEFAULT NULL,
        rejected_at DATETIME DEFAULT NULL,
        updated_at DATETIME DEFAULT NULL,
        updated_by INT(11) DEFAULT NULL,
        PRIMARY KEY (death_id),
        UNIQUE KEY registration_number (registration_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $result = $db->query($create_death_records_sql);
    return $result !== false;
}

// Function to add a town
function add_town($db, $town_name, $region = null, $zone = null, $status = 'Active') {
    $town_data = [
        'town_name' => $town_name,
        'region' => $region,
        'zone' => $zone,
        'status' => $status,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $db->insert('towns', $town_data);
}

// Function to add a kebele
function add_kebele($db, $kebele_name, $town_id, $kebele_code = null, $description = null, $status = 'Active') {
    $kebele_data = [
        'kebele_name' => $kebele_name,
        'kebele_code' => $kebele_code,
        'town_id' => $town_id,
        'description' => $description,
        'status' => $status,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $db->insert('kebeles', $kebele_data);
}

// Function to add an admin user
function add_admin_user($db, $username, $password, $fname, $lname, $email = null, $phone = null, $status = 'Active') {
    $admin_data = [
        'username' => $username,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'user_type' => 'admin',
        'fname' => $fname,
        'lname' => $lname,
        'email' => $email,
        'phone' => $phone,
        'status' => $status,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $db->insert('account', $admin_data);
}
?>
