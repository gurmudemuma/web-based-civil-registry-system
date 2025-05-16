<?php
/**
 * Test Template
 * 
 * This script tests if a template can be included.
 */

// Include initialization file
require_once 'includes/init.php';

// Check if template name is provided
if (!isset($_POST['template_name']) || empty($_POST['template_name'])) {
    echo '<div class="alert alert-danger">No template name provided</div>';
    exit;
}

// Get template name
$template_name = $_POST['template_name'];

// Check if template file exists
if (!defined('PATH_TEMPLATES') || !file_exists(PATH_TEMPLATES . '/' . $template_name . '.php')) {
    echo '<div class="alert alert-danger">Template file does not exist: ' . htmlspecialchars($template_name) . '</div>';
    exit;
}

// Try to include template
try {
    ob_start();
    include_template($template_name, ['page_title' => 'Test Template']);
    $output = ob_get_clean();
    
    if (!empty($output)) {
        echo '<div class="alert alert-success">Successfully included template: ' . htmlspecialchars($template_name) . '</div>';
        echo '<div class="mt-3"><strong>First 200 characters of output:</strong></div>';
        echo '<pre class="bg-light p-3 mt-2">' . htmlspecialchars(substr($output, 0, 200)) . '...</pre>';
    } else {
        echo '<div class="alert alert-warning">Template included but produced no output: ' . htmlspecialchars($template_name) . '</div>';
    }
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error including template: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>
