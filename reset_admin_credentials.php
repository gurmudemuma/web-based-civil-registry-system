<?php
/**
 * Reset Admin Credentials
 * 
 * This script resets the admin username and password in the database.
 * For security reasons, this file should be deleted after use.
 */

// Set error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include system initialization
require_once 'includes/init.php';

// Define new admin credentials
$admin_username = 'admin';
$admin_password = 'Admin@123';

// Function to reset admin credentials
function resetAdminCredentials($username, $password) {
    global $db, $security;
    
    try {
        // Check if admin exists
        $sql = "SELECT * FROM account WHERE user_type = 'admin' LIMIT 1";
        $admin = $db->getRecord($sql);
        
        // Hash the password
        $hashed_password = $security->hashPassword($password);
        
        if ($admin) {
            // Update existing admin
            $data = [
                'username' => $username,
                'password' => $hashed_password,
                'status' => 'active'
            ];
            
            $result = $db->update('account', $data, 'account_id = ?', [$admin['account_id']]);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Admin credentials updated successfully',
                    'admin_id' => $admin['account_id'],
                    'username' => $username,
                    'password' => $password,
                    'hashed_password' => $hashed_password
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update admin credentials: ' . $db->getError()
                ];
            }
        } else {
            // Create new admin
            $data = [
                'username' => $username,
                'password' => $hashed_password,
                'fname' => 'System',
                'lname' => 'Administrator',
                'email' => 'admin@example.com',
                'user_type' => 'admin',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $result = $db->insert('account', $data);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Admin account created successfully',
                    'admin_id' => $db->getLastInsertId(),
                    'username' => $username,
                    'password' => $password,
                    'hashed_password' => $hashed_password
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to create admin account: ' . $db->getError()
                ];
            }
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

// Function to clear login attempts
function clearLoginAttempts($username) {
    global $db;
    
    try {
        $sql = "DELETE FROM login_attempts WHERE username = ?";
        $result = $db->execute($sql, [$username]);
        
        return [
            'success' => true,
            'message' => 'Login attempts cleared successfully',
            'count' => $result
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error clearing login attempts: ' . $e->getMessage()
        ];
    }
}

// Function to check login with new credentials
function testLogin($username, $password) {
    global $db, $security;
    
    try {
        // Get user from database
        $sql = "SELECT * FROM account WHERE username = ?";
        $user = $db->getRecord($sql, [$username]);
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }
        
        // Verify password
        $password_verified = $security->verifyPassword($password, $user['password'], $user['account_id']); // Pass account_id
        
        if ($password_verified) {
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $user,
                'password_hash' => $user['password'],
                'verification_method' => 'security->verifyPassword'
            ];
        } else {
            // Try direct password_verify
            $direct_verified = password_verify($password, $user['password']);
            
            if ($direct_verified) {
                return [
                    'success' => true,
                    'message' => 'Login successful with direct password_verify',
                    'user' => $user,
                    'password_hash' => $user['password'],
                    'verification_method' => 'direct password_verify'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Password verification failed',
                'password_hash' => $user['password'],
                'hash_info' => password_get_info($user['password']),
                'md5_match' => md5($password) === $user['password'],
                'sha1_match' => sha1($password) === $user['password']
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

// Process form submission
$result = null;
$login_test = null;
$clear_attempts = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'reset_credentials') {
            // Get form values or use defaults
            $username = $_POST['username'] ?? $admin_username;
            $password = $_POST['password'] ?? $admin_password;
            
            // Reset admin credentials
            $result = resetAdminCredentials($username, $password);
            
            // If successful, also clear login attempts
            if ($result['success']) {
                $clear_attempts = clearLoginAttempts($username);
                
                // Test login with new credentials
                $login_test = testLogin($username, $password);
            }
        }
    }
}

// Start HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Credentials</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h1, h2, h3 {
            color: #333;
        }
        .success {
            color: green;
            background-color: #dff0d8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .error {
            color: red;
            background-color: #f2dede;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .warning {
            color: #8a6d3b;
            background-color: #fcf8e3;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .section {
            margin-bottom: 30px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn {
            padding: 8px 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background-color: #45a049;
        }
        form {
            margin-top: 15px;
        }
        input[type="text"], input[type="password"] {
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100%;
            box-sizing: border-box;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        pre {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Reset Admin Credentials</h1>
        
        <?php if (isset($result)): ?>
            <div class="section">
                <h2>Result</h2>
                <?php if ($result['success']): ?>
                    <div class="success">
                        <h3><?php echo htmlspecialchars($result['message']); ?></h3>
                        <p><strong>Admin ID:</strong> <?php echo $result['admin_id']; ?></p>
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($result['username']); ?></p>
                        <p><strong>Password:</strong> <?php echo htmlspecialchars($result['password']); ?></p>
                        <p><strong>Hashed Password:</strong> <?php echo htmlspecialchars($result['hashed_password']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="error">
                        <h3>Error</h3>
                        <p><?php echo htmlspecialchars($result['message']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($clear_attempts)): ?>
            <div class="section">
                <h2>Login Attempts</h2>
                <?php if ($clear_attempts['success']): ?>
                    <div class="success">
                        <p><?php echo htmlspecialchars($clear_attempts['message']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="error">
                        <p><?php echo htmlspecialchars($clear_attempts['message']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($login_test)): ?>
            <div class="section">
                <h2>Login Test</h2>
                <?php if ($login_test['success']): ?>
                    <div class="success">
                        <h3><?php echo htmlspecialchars($login_test['message']); ?></h3>
                        <p><strong>User ID:</strong> <?php echo $login_test['user']['account_id']; ?></p>
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($login_test['user']['username']); ?></p>
                        <p><strong>User Type:</strong> <?php echo htmlspecialchars($login_test['user']['user_type']); ?></p>
                        <p><strong>Verification Method:</strong> <?php echo htmlspecialchars($login_test['verification_method']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="error">
                        <h3>Login Test Failed</h3>
                        <p><?php echo htmlspecialchars($login_test['message']); ?></p>
                        <?php if (isset($login_test['password_hash'])): ?>
                            <p><strong>Password Hash:</strong> <?php echo htmlspecialchars($login_test['password_hash']); ?></p>
                            <p><strong>Hash Info:</strong></p>
                            <pre><?php print_r($login_test['hash_info']); ?></pre>
                            <p><strong>MD5 Match:</strong> <?php echo $login_test['md5_match'] ? 'Yes' : 'No'; ?></p>
                            <p><strong>SHA1 Match:</strong> <?php echo $login_test['sha1_match'] ? 'Yes' : 'No'; ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>Reset Admin Credentials</h2>
            <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="reset_credentials">
                
                <div>
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($admin_username); ?>">
                </div>
                
                <div>
                    <label for="password">Password:</label>
                    <input type="text" id="password" name="password" value="<?php echo htmlspecialchars($admin_password); ?>">
                </div>
                
                <button type="submit" class="btn">Reset Admin Credentials</button>
            </form>
        </div>
        
        <div class="section">
            <h2>Next Steps</h2>
            <ol>
                <li>After resetting the admin credentials, try logging in with the new username and password.</li>
                <li>If login is successful, delete this file immediately.</li>
                <li>If login still fails, check the error messages and try again with different settings.</li>
            </ol>
            
            <div style="margin-top: 15px;">
                <a href="login_page.php" class="btn">Go to Login Page</a>
            </div>
        </div>
        
        <div class="section">
            <h2>Warning</h2>
            <div class="error">
                <p>This file contains sensitive functionality that could compromise your system security.</p>
                <p>Delete this file immediately after resolving the login issues.</p>
            </div>
        </div>
    </div>
</body>
</html>
<?php
// End of file
?>
