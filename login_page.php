<?php
/**
 * Login Page
 *
 * This file provides the main login page for the Civil and Vital Event Registration System.
 * It handles authentication and redirects users to their appropriate dashboards.
 */

// Include system initialization
require_once 'includes/init.php';

// Initialize variables
$error = '';
$username = '';

// Check if user is already logged in
if ($session->isLoggedIn()) {
    // Redirect based on user type
    if ($session->isAdmin()) {
        redirect('admin_dashboard.php');
    } elseif ($session->isTownAdmin()) {
        redirect('town_dashboard.php');
    } elseif ($session->isKebeleAdmin()) {
        redirect('kebele_dashboard.php');
    } else {
        redirect('resident_dashboard.php');
    }
}

// Check for messages in the URL
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'expired':
            $error = "Your session has expired. Please log in again.";
            break;
        case 'security':
            $error = "Your session was terminated for security reasons. Please log in again.";
            log_security_event("Session terminated for security reasons", 'warning');
            break;
        case 'unauthorized':
            $error = "You are not authorized to access that page.";
            break;
        case 'logout':
            $session->setFlashMessage("You have been successfully logged out.", 'success');
            break;
        case 'db_error':
            $error = "Database connection error. Please try again later or contact the administrator.";
            break;
    }
}

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST" && $db->isConnected()) {
    // Verify CSRF token
    if (isset($_POST['csrf_token']) && !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error = "Invalid form submission. Please try again.";
        log_security_event("Invalid CSRF token in login form", 'warning');
    } else {
        $username = isset($_POST['username']) ? $security->sanitizeInput($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($username) || empty($password)) {
            $error = "Please enter both username and password";
        } else {
            try {
                // Check for too many login attempts
                if (!$security->checkLoginAttempts($username, $_SERVER['REMOTE_ADDR'])) {
                    $error = "Too many failed login attempts. Please try again later.";
                    log_security_event("Too many failed login attempts for username: $username", 'warning');
                } else {
                    // Attempt to get user from database
                    $sql = "SELECT * FROM account WHERE username = ?";
                    $user = $db->getRecord($sql, [$username]);

                    if ($user) {
                        // Check if account is active
                        if (isset($user['is_active']) && !$user['is_active']) {
                            $error = "This account has been deactivated. Please contact the administrator.";
                            log_security_event("Login attempt on inactive account: $username", 'warning');
                        } else {
                            // Verify password
                            if ($security->verifyPassword($password, $user['password'])) {
                                // Log successful login attempt
                                $security->logLoginAttempt($username, $_SERVER['REMOTE_ADDR'], true);

                                // If password is using old hash method, update it
                                if (!password_verify($password, $user['password'])) {
                                    $hashed_password = $security->hashPassword($password);
                                    $db->update('account', ['password' => $hashed_password], 'account_id = ?', [$user['account_id']]);
                                    log_security_event("Password updated to secure hash for user: {$user['username']}", 'info');
                                }

                                // Create user session
                                $session->createUserSession($user);

                                // Update last login time in database
                                $db->update('account', ['last_login' => date('Y-m-d H:i:s')], 'account_id = ?', [$user['account_id']]);

                                // Handle "Remember Me" functionality
                                if (isset($_POST['remember'])) {
                                    $session->createRememberToken($user['account_id']);
                                }

                                // Log user activity
                                $security->logUserActivity($user['account_id'], 'login', 'User logged in');
                                log_security_event("Successful login for user: $username", 'info');

                                // Use the login_redirect.php script to handle redirection
                                redirect('login_redirect.php');
                            } else {
                                // Log failed login attempt
                                $security->logLoginAttempt($username, $_SERVER['REMOTE_ADDR'], false);
                                log_security_event("Failed login attempt for username: $username", 'warning');
                                $error = "Invalid username or password";
                            }
                        }
                    } else {
                        // User not found
                        log_security_event("Login attempt with non-existent username: $username", 'warning');
                        $error = "Invalid username or password";
                    }
                }
            } catch (Exception $e) {
                log_error("Login Error: " . $e->getMessage());
                $error = "An error occurred during login. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - <?php echo SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/modern-business.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            padding: 20px;
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header img {
            max-width: 150px;
            margin-bottom: 20px;
        }
        .db-error-notice {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
            text-align: center;
        }
        .db-fix-link {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 10px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .credentials-table {
            margin-top: 20px;
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .credentials-table th, .credentials-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .credentials-table th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <img src="images/logo.png" alt="Logo">
                <h2>Login to <?php echo SYSTEM_NAME; ?></h2>
            </div>

            <?php if (!$db->isConnected()): ?>
            <div class="db-error-notice">
                <strong>Database Connection Error</strong>
                <p>The system cannot connect to the database. This might be because:</p>
                <ul style="text-align: left;">
                    <li>The database server is not running</li>
                    <li>The database credentials are incorrect</li>
                    <li>The database or required tables don't exist</li>
                </ul>
                <a href="db_rebuild.php" class="db-fix-link">Fix Database Issues</a>
            </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php echo $session->displayFlashMessage(); ?>

            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <!-- CSRF Protection -->
                <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required
                           value="<?php echo htmlspecialchars($username); ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Login</button>
                </div>
            </form>

            <h4>Default Accounts</h4>
            <table class="credentials-table">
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

            <div class="text-center">
                <a href="index.php">Back to Home</a>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
