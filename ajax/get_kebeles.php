<?php
/**
 * AJAX Endpoint: Get Kebeles by Town ID
 *
 * This file returns a JSON list of kebeles for a given town ID.
 */

// Include system initialization
require_once '../includes/init.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if town_id is provided
if (!isset($_GET['town_id']) || empty($_GET['town_id'])) {
    echo json_encode([
        'error' => 'Town ID is required'
    ]);
    exit;
}

// Sanitize input
$town_id = (int)$_GET['town_id'];

// Get kebeles for the town
try {
    $sql = "SELECT kebele_id, kebele_name FROM kebeles WHERE town_id = ? ORDER BY kebele_name";
    $kebeles = $db->getRecords($sql, [$town_id]);
    
    echo json_encode($kebeles);
} catch (Exception $e) {
    // Log error
    error_log("Error fetching kebeles: " . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'error' => 'Failed to fetch kebeles'
    ]);
}
?>
