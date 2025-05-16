<?php
/**
 * Test Login Script
 * 
 * This script tests the login process step by step.
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Test Login";

// Initialize variables
$log = [];
$errors = [];
$success = [];
$username = 'admin';
$password = 'admin123';

// Start the test
$log[] = "Starting login test for user: $username";

try {
    // Step 1: Check database connection
    $log[] = "Step 1: Checking database connection...";
    if (!$db->isConnected()) {
        throw new Exception("Database connection failed. Please check your database settings.");
    }
    $log[] = "Database connection successful.";
    
    // Step 2: Check if user exists
    $log[] = "Step 2: Checking if user exists...";
    $sql = "SELECT * FROM account WHERE username = ?";
    $user = $db->getRecord($sql, [$username]);
    
    if (!$user) {
        throw new Exception("User not found: $username");
    }
    $log[] = "User found: $username";
    $log[] = "User type: " . $user['user_type'];
    
    // Step 3: Check if account is active
    $log[] = "Step 3: Checking if account is active...";
    if (isset($user['is_active']) && !$user['is_active']) {
        throw new Exception("Account is inactive");
    }
    $log[] = "Account is active.";
    
    // Step 4: Verify password
    $log[] = "Step 4: Verifying password...";
    if (!$security->verifyPassword($password, $user['password'])) {
        throw new Exception("Invalid password");
    }
    $log[] = "Password verification successful.";
    
    // Step 5: Check sessions table
    $log[] = "Step 5: Checking sessions table...";
    $sql = "SHOW TABLES LIKE 'sessions'";
    $result = $db->query($sql);
    
    if (!$result || $result->rowCount() == 0) {
        $log[] = "Sessions table does not exist. Creating...";
        
        // Create sessions table
        $session_handler = new DatabaseSessionHandler($db, SESSION_LIFETIME);
        $session_handler->createSessionsTable();
        
        $log[] = "Sessions table created.";
    } else {
        $log[] = "Sessions table exists.";
    }
    
    // Step 6: Destroy any existing session
    $log[] = "Step 6: Destroying any existing session...";
    $session->destroy();
    $log[] = "Existing session destroyed.";
    
    // Step 7: Create user session
    $log[] = "Step 7: Creating user session...";
    $result = $session->createUserSession($user);
    
    if (!$result) {
        throw new Exception("Failed to create user session");
    }
    $log[] = "User session created successfully.";
    $log[] = "Session ID: " . session_id();
    
    // Step 8: Check if user is logged in
    $log[] = "Step 8: Checking if user is logged in...";
    if (!$session->isLoggedIn()) {
        throw new Exception("Session created but user is not logged in");
    }
    $log[] = "User is logged in.";
    
    // Step 9: Check user type
    $log[] = "Step 9: Checking user type...";
    $user_type = $session->getUserType();
    if ($user_type !== $user['user_type']) {
        throw new Exception("User type mismatch: expected {$user['user_type']}, got $user_type");
    }
    $log[] = "User type is correct: $user_type";
    
    // Step 10: Check dashboard files
    $log[] = "Step 10: Checking dashboard files...";
    $dashboard_file = '';
    $fallback_file = '';
    
    switch ($user_type) {
        case 'admin':
            $dashboard_file = 'admin_dashboard.php';
            $fallback_file = 'admin_dashboard_fallback.php';
            break;
        case 'town_admin':
            $dashboard_file = 'town_dashboard.php';
            $fallback_file = 'town_dashboard_fallback.php';
            break;
        case 'kebele_admin':
            $dashboard_file = 'kebele_dashboard.php';
            $fallback_file = 'kebele_dashboard_fallback.php';
            break;
        case 'resident':
            $dashboard_file = 'resident_dashboard.php';
            $fallback_file = 'resident_dashboard_fallback.php';
            break;
    }
    
    if (file_exists($dashboard_file)) {
        $log[] = "Dashboard file exists: $dashboard_file";
    } else {
        $log[] = "Dashboard file does not exist: $dashboard_file";
    }
    
    if (file_exists($fallback_file)) {
        $log[] = "Fallback dashboard file exists: $fallback_file";
    } else {
        $log[] = "Fallback dashboard file does not exist: $fallback_file";
    }
    
    // Step 11: Test redirection
    $log[] = "Step 11: Testing redirection...";
    $redirect_url = 'index.php';
    $dashboard_exists = false;
    
    // Determine appropriate dashboard based on user type
    switch ($user_type) {
        case 'admin':
            if (file_exists('admin_dashboard.php')) {
                $redirect_url = 'admin_dashboard.php';
                $dashboard_exists = true;
            } elseif (file_exists('admin_dashboard_fallback.php')) {
                $redirect_url = 'admin_dashboard_fallback.php';
                $dashboard_exists = true;
            }
            break;
        case 'town_admin':
            if (file_exists('town_dashboard.php')) {
                $redirect_url = 'town_dashboard.php';
                $dashboard_exists = true;
            } elseif (file_exists('town_dashboard_fallback.php')) {
                $redirect_url = 'town_dashboard_fallback.php';
                $dashboard_exists = true;
            }
            break;
        case 'kebele_admin':
            if (file_exists('kebele_dashboard.php')) {
                $redirect_url = 'kebele_dashboard.php';
                $dashboard_exists = true;
            } elseif (file_exists('kebele_dashboard_fallback.php')) {
                $redirect_url = 'kebele_dashboard_fallback.php';
                $dashboard_exists = true;
            }
            break;
        case 'resident':
            if (file_exists('resident_dashboard.php')) {
                $redirect_url = 'resident_dashboard.php';
                $dashboard_exists = true;
            } elseif (file_exists('resident_dashboard_fallback.php')) {
                $redirect_url = 'resident_dashboard_fallback.php';
                $dashboard_exists = true;
            }
            break;
        default:
            $redirect_url = 'index.php';
    }
    
    // Always use fallback dashboards for now until template system is fixed
    if ($user_type === 'admin' && file_exists('admin_dashboard_fallback.php')) {
        $redirect_url = 'admin_dashboard_fallback.php';
    }
    if ($user_type === 'town_admin' && file_exists('town_dashboard_fallback.php')) {
        $redirect_url = 'town_dashboard_fallback.php';
    }
    if ($user_type === 'kebele_admin' && file_exists('kebele_dashboard_fallback.php')) {
        $redirect_url = 'kebele_dashboard_fallback.php';
    }
    if ($user_type === 'resident' && file_exists('resident_dashboard_fallback.php')) {
        $redirect_url = 'resident_dashboard_fallback.php';
    }
    
    $log[] = "Redirection URL: $redirect_url";
    
    // All steps completed successfully
    $success[] = "Login test completed successfully. User is logged in and ready to be redirected to $redirect_url.";
    
} catch (Exception $e) {
    $errors[] = "Error: " . $e->getMessage();
    $log[] = "Error: " . $e->getMessage();
}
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
                <h4>Errors:</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <h4>Success:</h4>
                <ul>
                    <?php foreach ($success as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="card mb-4">
            <div class="card-header">
                <h3>Session Information</h3>
            </div>
            <div class="card-body">
                <p><strong>Session Status:</strong> <?php echo session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive'; ?></p>
                <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
                <p><strong>Session Name:</strong> <?php echo session_name(); ?></p>
                <p><strong>User Logged In:</strong> <?php echo $session->isLoggedIn() ? 'Yes' : 'No'; ?></p>
                
                <?php if ($session->isLoggedIn()): ?>
                    <p><strong>User ID:</strong> <?php echo $session->getUserId(); ?></p>
                    <p><strong>User Type:</strong> <?php echo $session->getUserType(); ?></p>
                    <p><strong>User Name:</strong> <?php echo htmlspecialchars($session->getUserName()); ?></p>
                <?php endif; ?>
                
                <h4>Session Data:</h4>
                <pre><?php print_r($_SESSION); ?></pre>
            </div>
        </div>
        
        <h3>Test Log</h3>
        <div class="log-container">
            <?php foreach ($log as $entry): ?>
                <p class="log-entry"><?php echo htmlspecialchars($entry); ?></p>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
            <a href="login_page.php" class="btn btn-primary">Go to Login</a>
            <?php if ($session->isLoggedIn()): ?>
                <a href="<?php echo $redirect_url; ?>" class="btn btn-success">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
