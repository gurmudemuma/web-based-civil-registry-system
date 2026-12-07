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
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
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
                            if ($security->verifyPassword($password, $user['password'], $user['account_id'])) { // Pass account_id
                                // Log successful login attempt
                                $security->logLoginAttempt($username, $_SERVER['REMOTE_ADDR'], true);

                                // The re-hashing logic is now inside verifyPassword, so this block can be simplified or removed
                                // For now, let's comment it out to avoid duplicate rehashing attempts.
                                // if (!password_verify($password, $user['password'])) {
                                //    $hashed_password = $security->hashPassword($password);
                                //    $db->update('account', ['password' => $hashed_password], 'account_id = ?', [$user['account_id']]);
                                //    log_security_event("Password updated to secure hash for user: {$user['username']} (from login_page)", 'info');
                                // }

                                // Create user session with detailed logging
                                $session_created = $session->createUserSession($user);

                                if (!$session_created) {
                                    error_log("Failed to create session for user: {$user['username']} (ID: {$user['account_id']})");
                                    $error = "Failed to create user session. Please try again.";
                                    // Log security event
                                    log_security_event("Session creation failed for user: {$user['username']}", 'warning');
                                } else {
                                    // Update last login time in database
                                    $update_result = $db->update('account', ['last_login' => date('Y-m-d H:i:s')], 'account_id = ?', [$user['account_id']]);

                                    if (!$update_result) {
                                        error_log("Failed to update last login time for user: {$user['username']} (ID: {$user['account_id']})");
                                        // Non-critical error, don't show to user
                                    }

                                    // Log detailed login information
                                    error_log("User login successful: Username: {$user['username']}, ID: {$user['account_id']}, Type: {$user['user_type']}, IP: {$_SERVER['REMOTE_ADDR']}, User Agent: {$_SERVER['HTTP_USER_AGENT']}");
                                }

                                // Handle "Remember Me" functionality
                                if (isset($_POST['remember'])) {
                                    $session->createRememberToken($user['account_id']);
                                }

                                // Log user activity
                                log_activity('User logged in', 'login', $user['account_id']);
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
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            width: 100%;
            max-width: 550px; /* Increased container width */
        }
        .login-container {
            width: 100%;
            margin: 0 auto;
            padding: 40px 50px; /* Increased padding for more space */
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            min-height: 600px; /* Set minimum height */
        }
        .login-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .login-header img {
            max-width: 120px; /* Increased logo size */
            margin-bottom: 20px; /* Increased margin */
        }
        .login-header h2 {
            color: #2d3748;
            font-weight: 700;
            margin-bottom: 8px; /* Increased margin */
            font-size: 28px; /* Increased font size */
        }
        .login-header p {
            color: #718096;
            margin-bottom: 20px; /* Increased margin */
            font-size: 16px; /* Increased font size */
        }
        .login-divider {
            display: flex;
            align-items: center;
            margin: 15px 0;
        }
        .login-divider span:first-child,
        .login-divider span:last-child {
            flex: 1;
            height: 1px;
            background-color: #e2e8f0;
        }
        .login-divider-text {
            padding: 0 12px;
            color: #718096;
            font-size: 13px;
            font-weight: 500;
        }
        .form-group {
            margin-bottom: 25px; /* Increased margin */
        }
        .form-group label {
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px; /* Increased margin */
            font-size: 15px; /* Increased font size */
            display: block;
        }
        .form-control {
            height: 46px; /* Increased height */
            border: 1px solid #e2e8f0;
            padding: 10px 15px; /* Increased padding */
            font-size: 15px; /* Increased font size */
            width: 100%;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .input-group .form-control {
            border-radius: 0;
        }
        .form-control:focus {
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.15);
            outline: none;
        }
        .input-group {
            display: flex;
            align-items: center;
        }
        .input-group-text {
            background-color: #f7fafc;
            border: 1px solid #e2e8f0;
            color: #4a5568;
            padding: 10px 15px; /* Increased padding */
            font-size: 15px; /* Increased font size */
            height: 46px; /* Match input height */
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .input-group-text:first-child {
            border-radius: 6px 0 0 6px;
            border-right: none;
        }
        .input-group-text:last-child {
            border-radius: 0 6px 6px 0;
            border-left: none;
        }
        .btn-primary {
            background-color: #4299e1;
            border: none;
            height: 46px; /* Increased height */
            border-radius: 6px;
            font-weight: 600;
            font-size: 15px; /* Increased font size */
            letter-spacing: 0.3px;
            transition: all 0.2s ease;
            width: 100%;
            color: white;
        }
        .btn-primary:hover {
            background-color: #3182ce;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(66, 153, 225, 0.2);
        }
        .form-check {
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }
        .form-check-input {
            margin-top: 0.2rem;
            margin-left: -1.5rem;
        }
        .form-check-label {
            color: #718096;
            cursor: pointer;
            font-size: 14px;
        }
        .db-error-notice {
            background-color: #fff5f5;
            color: #e53e3e;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            border-left: 4px solid #e53e3e;
            text-align: left;
        }
        .db-fix-link {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 16px;
            background-color: #4a89dc;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .db-fix-link:hover {
            background-color: #3a79cc;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 137, 220, 0.4);
            color: white;
            text-decoration: none;
        }

        .text-center a {
            color: #4a89dc;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .text-center a:hover {
            color: #3a79cc;
            text-decoration: underline;
        }
        .alert {
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border: none;
        }
        .alert-danger {
            background-color: #fff5f5;
            color: #e53e3e;
            border-left: 4px solid #e53e3e;
        }
        .alert-success {
            background-color: #f0fff4;
            color: #38a169;
            border-left: 4px solid #38a169;
        }
        .login-footer {
            margin-top: auto;
            padding-top: 20px;
        }
        .btn-outline-secondary {
            color: #4a5568;
            border: 1px solid #e2e8f0;
            background-color: transparent;
            height: 46px; /* Increased height */
            border-radius: 6px;
            font-weight: 500;
            font-size: 15px; /* Increased font size */
            transition: all 0.2s ease;
            width: 100%;
        }
        .btn-outline-secondary:hover {
            background-color: #f7fafc;
            border-color: #cbd5e0;
            color: #2d3748;
        }
        .mb-3 {
            margin-bottom: 1rem;
        }
        .text-muted {
            color: #718096;
        }
        .mt-3 {
            margin-top: 1rem;
        }
        @media (max-width: 576px) {
            .container {
                max-width: 100%;
                padding: 0 15px;
            }
            .login-container {
                padding: 30px; /* Adjusted padding for mobile */
                min-height: 550px; /* Reduced minimum height for mobile */
            }
            .login-header img {
                max-width: 100px; /* Adjusted logo size for mobile */
            }
            .login-header h2 {
                font-size: 24px; /* Adjusted font size for mobile */
            }
            .form-group {
                margin-bottom: 20px; /* Adjusted margin for mobile */
            }
            .btn-primary, .btn-outline-secondary {
                height: 44px; /* Adjusted height for mobile */
            }
            .login-footer {
                padding-top: 15px; /* Reduced padding for mobile */
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <img src="images/logo.png" alt="Logo">
                <h2>Welcome Back!</h2>
                <p class="text-muted">Login to access the system</p>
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
                    <label for="username">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-user"></i></span>
                        <input type="text" name="username" id="username" class="form-control" placeholder="Enter username" required
                               value="<?php echo htmlspecialchars($username); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                        <span class="input-group-text" onclick="togglePassword()" style="cursor: pointer;">
                            <i class="fa fa-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        LOGIN
                    </button>
                </div>
            </form>

            <script>
                function togglePassword() {
                    var passwordField = document.getElementById("password");
                    var toggleIcon = document.getElementById("toggleIcon");

                    if (passwordField.type === "password") {
                        passwordField.type = "text";
                        toggleIcon.className = "fa fa-eye-slash";
                    } else {
                        passwordField.type = "password";
                        toggleIcon.className = "fa fa-eye";
                    }
                }
            </script>

            <!-- Spacer to push footer to bottom -->
            <div style="flex-grow: 1; min-height: 30px;"></div>

            <!-- Footer section with back to home and copyright -->
            <div class="login-footer">
                <div class="login-divider">
                    <span></span>
                    <span class="login-divider-text">or</span>
                    <span></span>
                </div>

                <div class="form-group mb-4">
                    <a href="index.php" class="btn btn-outline-secondary">
                        Back to Home
                    </a>
                </div>

                <div class="text-center">
                    <p class="text-muted mb-0">
                        <small>&copy; <?php echo date('Y'); ?> CVRS. All rights reserved.</small>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
