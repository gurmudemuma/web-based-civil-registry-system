<?php
/**
 * Reset Password
 *
 * This script allows resetting passwords for user accounts.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Reset Password';

// Initialize variables
$success_message = '';
$error_message = '';
$username = '';

// Get account data for dropdown
$account_data = [];
try {
    $sql = "SELECT account_id, username, user_type, fname, lname FROM account ORDER BY username";
    $account_data = $db->getRecords($sql);
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error_message = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $account_id = isset($_POST['account_id']) ? intval($_POST['account_id']) : 0;
        $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
        
        // Validate input
        if ($account_id <= 0) {
            $error_message = 'Please select a user account.';
        } elseif (empty($new_password)) {
            $error_message = 'Please enter a new password.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error_message = 'Password must be at least 6 characters long.';
        } else {
            // Reset password
            try {
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update the account
                $sql = "UPDATE account SET password = ? WHERE account_id = ?";
                $result = $db->query($sql, [$hashed_password, $account_id]);
                
                if ($result) {
                    // Get username for success message
                    foreach ($account_data as $account) {
                        if ($account['account_id'] == $account_id) {
                            $username = $account['username'];
                            break;
                        }
                    }
                    
                    $success_message = "Password for user '$username' has been reset successfully.";
                } else {
                    $error_message = 'Failed to reset password. Please try again.';
                }
            } catch (Exception $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Simple HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            background-color: #f8f9fa;
        }
        .card {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="my-4"><?php echo htmlspecialchars($page_title); ?></h1>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Reset User Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            
                            <div class="mb-3">
                                <label for="account_id" class="form-label">Select User</label>
                                <select class="form-select" id="account_id" name="account_id" required>
                                    <option value="">-- Select User --</option>
                                    <?php foreach ($account_data as $account): ?>
                                        <option value="<?php echo htmlspecialchars($account['account_id']); ?>">
                                            <?php echo htmlspecialchars($account['username'] . ' (' . $account['user_type'] . ') - ' . $account['fname'] . ' ' . $account['lname']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="form-text">Password must be at least 6 characters long.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Reset Password</button>
                                <a href="view_accounts.php" class="btn btn-secondary">View Accounts</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Default Passwords</h5>
                    </div>
                    <div class="card-body">
                        <p>If you're resetting passwords for test accounts, you may want to use these default passwords:</p>
                        <ul>
                            <li><strong>Admin:</strong> admin123</li>
                            <li><strong>Town Admin:</strong> town123</li>
                            <li><strong>Kebele Admin:</strong> kebele123</li>
                            <li><strong>Resident:</strong> resident123</li>
                        </ul>
                        <p>These passwords are easy to remember for testing purposes, but in a production environment, you should use stronger passwords.</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="view_accounts.php" class="btn btn-info">
                                <i class="fa fa-users"></i> View Accounts
                            </a>
                            <a href="enhanced_login.php" class="btn btn-success">
                                <i class="fa fa-sign-in"></i> Login
                            </a>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fa fa-home"></i> Go to Homepage
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
