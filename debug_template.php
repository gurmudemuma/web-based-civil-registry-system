<?php
/**
 * Debug Template System
 * 
 * This script helps diagnose issues with the template system.
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Debug Template System";

// Check if user is logged in
$is_logged_in = $session->isLoggedIn();
$user_type = $session->getUserType();

// Initialize variables
$log = [];
$errors = [];
$success = false;

// Check if PATH_TEMPLATES is defined
if (defined('PATH_TEMPLATES')) {
    $log[] = "✅ PATH_TEMPLATES is defined: " . PATH_TEMPLATES;
} else {
    $errors[] = "❌ PATH_TEMPLATES is not defined";
    $log[] = "❌ PATH_TEMPLATES is not defined";
}

// Check if templates directory exists
if (defined('PATH_TEMPLATES') && file_exists(PATH_TEMPLATES)) {
    $log[] = "✅ Templates directory exists";
} else {
    $errors[] = "❌ Templates directory does not exist";
    $log[] = "❌ Templates directory does not exist";
}

// Check if global_header.php exists
if (defined('PATH_TEMPLATES') && file_exists(PATH_TEMPLATES . '/global_header.php')) {
    $log[] = "✅ global_header.php exists";
} else {
    $errors[] = "❌ global_header.php does not exist";
    $log[] = "❌ global_header.php does not exist";
}

// Check if global_footer.php exists
if (defined('PATH_TEMPLATES') && file_exists(PATH_TEMPLATES . '/global_footer.php')) {
    $log[] = "✅ global_footer.php exists";
} else {
    $errors[] = "❌ global_footer.php does not exist";
    $log[] = "❌ global_footer.php does not exist";
}

// Check if include_template function exists
if (function_exists('include_template')) {
    $log[] = "✅ include_template function exists";
} else {
    $errors[] = "❌ include_template function does not exist";
    $log[] = "❌ include_template function does not exist";
}

// Check if admin_dashboard.php exists
if (file_exists('admin_dashboard.php')) {
    $log[] = "✅ admin_dashboard.php exists";
} else {
    $errors[] = "❌ admin_dashboard.php does not exist";
    $log[] = "❌ admin_dashboard.php does not exist";
}

// Check if admin_dashboard_fallback.php exists
if (file_exists('admin_dashboard_fallback.php')) {
    $log[] = "✅ admin_dashboard_fallback.php exists";
} else {
    $errors[] = "❌ admin_dashboard_fallback.php does not exist";
    $log[] = "❌ admin_dashboard_fallback.php does not exist";
}

// Check if login_redirect.php exists
if (file_exists('login_redirect.php')) {
    $log[] = "✅ login_redirect.php exists";
} else {
    $errors[] = "❌ login_redirect.php does not exist";
    $log[] = "❌ login_redirect.php does not exist";
}

// Try to include global_header.php
if (defined('PATH_TEMPLATES') && file_exists(PATH_TEMPLATES . '/global_header.php')) {
    try {
        ob_start();
        include_template('global_header', ['page_title' => $page_title]);
        $header_output = ob_get_clean();
        
        if (!empty($header_output)) {
            $log[] = "✅ Successfully included global_header.php";
        } else {
            $errors[] = "❌ global_header.php included but produced no output";
            $log[] = "❌ global_header.php included but produced no output";
        }
    } catch (Exception $e) {
        $errors[] = "❌ Error including global_header.php: " . $e->getMessage();
        $log[] = "❌ Error including global_header.php: " . $e->getMessage();
    }
}

// Success if no errors
$success = empty($errors);
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $page_title; ?> - <?php echo SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <style>
        .container {
            max-width: 800px;
            margin: 50px auto;
        }
        .log-container {
            max-height: 400px;
            overflow-y: auto;
            background-color: #f5f5f5;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .log-entry {
            margin: 0;
            padding: 3px 0;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo $page_title; ?></h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <h4>Issues Found:</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><strong>Success!</strong> No issues found with the template system.</p>
            </div>
        <?php endif; ?>
        
        <div class="card mb-4">
            <div class="card-header">
                <h3>User Information</h3>
            </div>
            <div class="card-body">
                <p><strong>Logged In:</strong> <?php echo $is_logged_in ? 'Yes' : 'No'; ?></p>
                <?php if ($is_logged_in): ?>
                    <p><strong>User Type:</strong> <?php echo htmlspecialchars($user_type); ?></p>
                    <p><strong>User Name:</strong> <?php echo htmlspecialchars($session->getUserName()); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h3>Template System Test</h3>
            </div>
            <div class="card-body">
                <p>This section tests the template system by trying to include a simple template.</p>
                
                <div class="form-group">
                    <label for="template_name">Template Name:</label>
                    <input type="text" id="template_name" class="form-control" value="global_header">
                </div>
                
                <button id="test_template" class="btn btn-primary">Test Template</button>
                
                <div id="template_result" class="mt-3"></div>
            </div>
        </div>
        
        <h3>Diagnostic Log</h3>
        <div class="log-container">
            <?php foreach ($log as $entry): ?>
                <p class="log-entry"><?php echo htmlspecialchars($entry); ?></p>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <a href="admin_dashboard_fallback.php" class="btn btn-success">Admin Dashboard Fallback</a>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#test_template').click(function() {
                var template_name = $('#template_name').val();
                $('#template_result').html('<div class="alert alert-info">Testing template: ' + template_name + '...</div>');
                
                $.ajax({
                    url: 'test_template.php',
                    type: 'POST',
                    data: {template_name: template_name},
                    success: function(response) {
                        $('#template_result').html(response);
                    },
                    error: function() {
                        $('#template_result').html('<div class="alert alert-danger">Error testing template</div>');
                    }
                });
            });
        });
    </script>
</body>
</html>
