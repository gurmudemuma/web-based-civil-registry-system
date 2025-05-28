<?php
/**
 * Add Registration Sample Data Script
 *
 * This script adds sample data for each registration form.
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
    <title>Add Registration Sample Data</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        .section { margin-bottom: 30px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .section h2 { margin-top: 0; }
    </style>
</head>
<body>
    <h1>Add Registration Sample Data</h1>';

try {
    // Check database connection
    if (!$db) {
        throw new Exception("Database connection not available");
    }

    output_message("Database connection successful");

    // Begin transaction
    $db->beginTransaction();

    // Get kebele ID
    $sql = "SELECT * FROM kebeles WHERE kebele_name = 'Bole'";
    $kebele = $db->getRecord($sql);

    if (!$kebele) {
        throw new Exception("Kebele 'Bole' not found. Please run add_sample_data.php first.");
    }

    $kebele_id = $kebele['kebele_id'];
    $town_id = $kebele['town_id'];

    // 1. Add Birth Registration
    echo '<div class="section"><h2>1. Adding Birth Registration</h2>';

    // Create birth_records table if it doesn't exist
    if (create_birth_records_table($db)) {
        output_message("Ensured birth_records table exists");
    } else {
        throw new Exception("Failed to create birth_records table");
    }

    // Check if birth record already exists
    $sql = "SELECT * FROM birth_records WHERE fname = 'David' AND lname = 'Doe'";
    $birth_record = $db->getRecord($sql);

    if ($birth_record) {
        output_message("Birth record already exists with ID: " . $birth_record['child_id']);
    } else {
        // Generate child ID
        $year = date('y');
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(child_id, '/', 1) AS UNSIGNED)) as max_id
                FROM birth_records
                WHERE child_id LIKE 'BR%'";
        $result = $db->getRecord($sql);
        $next_id = ($result && isset($result['max_id'])) ? ($result['max_id'] + 1) : 1;
        $child_id = 'BR' . str_pad($next_id, 5, '0', STR_PAD_LEFT) . '/' . $year;

        // Insert birth record
        $birth_data = [
            'child_id' => $child_id,
            'fname' => 'David',
            'mname' => 'John',
            'lname' => 'Doe',
            'gender' => 'Male',
            'place_of_birth' => 'Bole Hospital',
            'birth_weight' => 3.5,
            'mother_name' => 'Jane Sarah Doe',
            'family_religion' => 'Orthodox',
            'father_occupation' => 'Software Engineer',
            'mother_occupation' => 'Teacher',
            'mother_age' => 32,
            'father_age' => 35,
            'family_phone' => '+251944567890',
            'kebele_id' => $kebele_id,
            'town_id' => $town_id,
            'registered_by' => 1,
            'registration_date' => date('Y-m-d H:i:s'),
            'status' => 'Pending'
        ];

        $result = $db->insert('birth_records', $birth_data);

        if ($result) {
            output_message("Birth record added successfully with ID: $child_id");
        } else {
            throw new Exception("Failed to add birth record");
        }
    }

    echo '</div>';

    // 2. Add Death Registration
    echo '<div class="section"><h2>2. Adding Death Registration</h2>';

    // Create persons table if it doesn't exist
    if (create_persons_table($db)) {
        output_message("Ensured persons table exists");
    } else {
        throw new Exception("Failed to create persons table");
    }

    // First, add a person for death registration
    $sql = "SELECT * FROM persons WHERE fname = 'Robert' AND lname = 'Smith'";
    $person = $db->getRecord($sql);

    if (!$person) {
        $person_data = [
            'fname' => 'Robert',
            'mname' => 'James',
            'lname' => 'Smith',
            'gender' => 'Male',
            'date_of_birth' => '1950-05-15',
            'kebele_id' => $kebele_id,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $person_id = $db->insert('persons', $person_data);

        if ($person_id) {
            output_message("Person added successfully with ID: $person_id");
        } else {
            // Try direct SQL as a fallback
            $direct_sql = "INSERT INTO persons (fname, mname, lname, gender, date_of_birth, kebele_id, status, created_at)
                           VALUES ('Robert', 'James', 'Smith', 'Male', '1950-05-15', $kebele_id, 'active', NOW())";
            $result = $db->query($direct_sql);

            if ($result) {
                $person_id = $db->lastInsertId();
                output_message("Person added successfully with ID: $person_id using direct SQL");
            } else {
                throw new Exception("Failed to add person");
            }
        }
    } else {
        $person_id = $person['person_id'];
        output_message("Person already exists with ID: $person_id");
    }

    // Create death_records table if it doesn't exist
    if (create_death_records_table($db)) {
        output_message("Ensured death_records table exists");
    } else {
        throw new Exception("Failed to create death_records table");
    }

    // Check if death record already exists
    $sql = "SELECT * FROM death_records WHERE person_id = ?";
    $death_record = $db->getRecord($sql, [$person_id]);

    if ($death_record) {
        output_message("Death record already exists with ID: " . $death_record['death_id']);
    } else {
        // Insert death record
        $death_data = [
            'person_id' => $person_id,
            'date_of_death' => date('Y-m-d', strtotime('-1 week')),
            'place_of_death' => 'Bole Hospital',
            'cause_of_death' => 'Natural causes',
            'informant_name' => 'Mary Smith',
            'informant_relationship' => 'Daughter',
            'kebele_id' => $kebele_id,
            'notes' => 'Peaceful passing surrounded by family',
            'status' => 'pending',
            'registered_by' => 1,
            'registered_at' => date('Y-m-d H:i:s')
        ];

        $death_id = $db->insert('death_records', $death_data);

        if ($death_id) {
            // Update person status
            $update_data = [
                'status' => 'deceased',
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => 1
            ];

            $db->update('persons', $update_data, 'person_id = ?', [$person_id]);

            output_message("Death record added successfully with ID: $death_id");
        } else {
            throw new Exception("Failed to add death record");
        }
    }

    echo '</div>';

    // 3. Add Marriage Registration
    echo '<div class="section"><h2>3. Adding Marriage Registration</h2>';

    // Create marriage_records table if it doesn't exist
    if (create_marriage_records_table($db)) {
        output_message("Ensured marriage_records table exists");
    } else {
        throw new Exception("Failed to create marriage_records table");
    }

    // First, add husband and wife for marriage registration
    $sql = "SELECT * FROM persons WHERE fname = 'Michael' AND lname = 'Johnson'";
    $husband = $db->getRecord($sql);

    if (!$husband) {
        $husband_data = [
            'fname' => 'Michael',
            'mname' => 'Thomas',
            'lname' => 'Johnson',
            'gender' => 'Male',
            'date_of_birth' => '1985-08-20',
            'kebele_id' => $kebele_id,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $husband_id = $db->insert('persons', $husband_data);

        if ($husband_id) {
            output_message("Husband added successfully with ID: $husband_id");
        } else {
            throw new Exception("Failed to add husband");
        }
    } else {
        $husband_id = $husband['person_id'];
        output_message("Husband already exists with ID: $husband_id");
    }

    $sql = "SELECT * FROM persons WHERE fname = 'Sarah' AND lname = 'Williams'";
    $wife = $db->getRecord($sql);

    if (!$wife) {
        $wife_data = [
            'fname' => 'Sarah',
            'mname' => 'Elizabeth',
            'lname' => 'Williams',
            'gender' => 'Female',
            'date_of_birth' => '1988-04-12',
            'kebele_id' => $kebele_id,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $wife_id = $db->insert('persons', $wife_data);

        if ($wife_id) {
            output_message("Wife added successfully with ID: $wife_id");
        } else {
            throw new Exception("Failed to add wife");
        }
    } else {
        $wife_id = $wife['person_id'];
        output_message("Wife already exists with ID: $wife_id");
    }

    // Check if marriage record already exists
    $sql = "SELECT * FROM marriage_records WHERE husband_id = ? AND wife_id = ?";
    $marriage_record = $db->getRecord($sql, [$husband_id, $wife_id]);

    if ($marriage_record) {
        output_message("Marriage record already exists with ID: " . $marriage_record['marriage_id']);
        $marriage_id = $marriage_record['marriage_id'];
    } else {
        // Insert marriage record
        $marriage_data = [
            'husband_id' => $husband_id,
            'wife_id' => $wife_id,
            'marriage_date' => date('Y-m-d', strtotime('-1 month')),
            'marriage_place' => 'Bole Community Center',
            'witness1_name' => 'James Wilson',
            'witness1_address' => 'Bole, House No. 123',
            'witness2_name' => 'Emily Davis',
            'witness2_address' => 'Bole, House No. 456',
            'kebele_id' => $kebele_id,
            'notes' => 'Beautiful ceremony with family and friends',
            'status' => 'pending',
            'registered_by' => 1,
            'registered_at' => date('Y-m-d H:i:s')
        ];

        $marriage_id = $db->insert('marriage_records', $marriage_data);

        if ($marriage_id) {
            // Update husband's marital status
            $update_data = [
                'marital_status' => 'married',
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => 1
            ];

            $db->update('persons', $update_data, 'person_id = ?', [$husband_id]);

            // Update wife's marital status
            $db->update('persons', $update_data, 'person_id = ?', [$wife_id]);

            output_message("Marriage record added successfully with ID: $marriage_id");
        } else {
            throw new Exception("Failed to add marriage record");
        }
    }

    echo '</div>';

    // 4. Add Divorce Registration
    echo '<div class="section"><h2>4. Adding Divorce Registration</h2>';

    // Create divorce_records table if it doesn't exist
    if (create_divorce_records_table($db)) {
        output_message("Ensured divorce_records table exists");
    } else {
        throw new Exception("Failed to create divorce_records table");
    }

    // Check if divorce record already exists
    $sql = "SELECT * FROM divorce_records WHERE marriage_id = ?";
    $divorce_record = $db->getRecord($sql, [$marriage_id]);

    if ($divorce_record) {
        output_message("Divorce record already exists with ID: " . $divorce_record['divorce_id']);
    } else {
        // Insert divorce record
        $divorce_data = [
            'marriage_id' => $marriage_id,
            'divorce_date' => date('Y-m-d', strtotime('-1 day')),
            'divorce_reason' => 'Irreconcilable differences',
            'court_name' => 'Bole District Court',
            'court_case_number' => 'DC-2023/456',
            'kebele_id' => $kebele_id,
            'notes' => 'Amicable settlement reached',
            'status' => 'pending',
            'registered_by' => 1,
            'registered_at' => date('Y-m-d H:i:s')
        ];

        $divorce_id = $db->insert('divorce_records', $divorce_data);

        if ($divorce_id) {
            // Update marriage status
            $update_data = [
                'status' => 'divorced',
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => 1
            ];

            $db->update('marriage_records', $update_data, 'marriage_id = ?', [$marriage_id]);

            // Update husband's marital status
            $update_data = [
                'marital_status' => 'divorced',
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => 1
            ];

            $db->update('persons', $update_data, 'person_id = ?', [$husband_id]);

            // Update wife's marital status
            $db->update('persons', $update_data, 'person_id = ?', [$wife_id]);

            output_message("Divorce record added successfully with ID: $divorce_id");
        } else {
            throw new Exception("Failed to add divorce record");
        }
    }

    echo '</div>';

    // Commit transaction
    $db->commit();

    output_message("All registration sample data added successfully!");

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
