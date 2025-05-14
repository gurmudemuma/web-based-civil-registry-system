<?php
/**
 * Create Default Users
 *
 * This script creates default users for each role in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Create Default Users';

// Initialize variables
$success_messages = [];
$error_messages = [];

// Check if users already exist
$user_exists = false;
try {
    $sql = "SELECT COUNT(*) as count FROM account";
    $result = $db->getRecord($sql);
    
    if ($result && $result['count'] > 0) {
        $user_exists = true;
    }
} catch (Exception $e) {
    $error_messages[] = 'Error checking users: ' . $e->getMessage();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error_messages[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';
        
        if ($confirm !== 'YES') {
            $error_messages[] = 'Please type YES to confirm.';
        } else {
            // Create default users
            try {
                // Begin transaction
                $db->beginTransaction();
                
                // Create admin user
                $admin_data = [
                    'username' => 'admin',
                    'password' => password_hash('admin123', PASSWORD_DEFAULT),
                    'user_type' => 'admin',
                    'fname' => 'System',
                    'lname' => 'Administrator',
                    'email' => 'admin@example.com',
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $admin_id = $db->insert('account', $admin_data);
                
                if (!$admin_id) {
                    throw new Exception('Failed to create admin user.');
                }
                
                $success_messages[] = 'Admin user created successfully.';
                
                // Create town
                $town_data = [
                    'town_name' => 'Addis Ababa',
                    'region' => 'Addis Ababa',
                    'zone' => 'Central',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $town_id = $db->insert('towns', $town_data);
                
                if (!$town_id) {
                    throw new Exception('Failed to create town.');
                }
                
                $success_messages[] = 'Town created successfully.';
                
                // Create town admin user
                $town_admin_data = [
                    'username' => 'town_admin',
                    'password' => password_hash('town123', PASSWORD_DEFAULT),
                    'user_type' => 'town_admin',
                    'fname' => 'Town',
                    'lname' => 'Administrator',
                    'email' => 'town@example.com',
                    'status' => 'active',
                    'town_id' => $town_id,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $town_admin_id = $db->insert('account', $town_admin_data);
                
                if (!$town_admin_id) {
                    throw new Exception('Failed to create town admin user.');
                }
                
                $success_messages[] = 'Town admin user created successfully.';
                
                // Create kebele
                $kebele_data = [
                    'kebele_name' => 'Bole',
                    'town_id' => $town_id,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $kebele_id = $db->insert('kebeles', $kebele_data);
                
                if (!$kebele_id) {
                    throw new Exception('Failed to create kebele.');
                }
                
                $success_messages[] = 'Kebele created successfully.';
                
                // Create kebele admin user
                $kebele_admin_data = [
                    'username' => 'kebele_admin',
                    'password' => password_hash('kebele123', PASSWORD_DEFAULT),
                    'user_type' => 'kebele_admin',
                    'fname' => 'Kebele',
                    'lname' => 'Administrator',
                    'email' => 'kebele@example.com',
                    'status' => 'active',
                    'town_id' => $town_id,
                    'kebele_id' => $kebele_id,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $kebele_admin_id = $db->insert('account', $kebele_admin_data);
                
                if (!$kebele_admin_id) {
                    throw new Exception('Failed to create kebele admin user.');
                }
                
                $success_messages[] = 'Kebele admin user created successfully.';
                
                // Create person
                $person_data = [
                    'fname' => 'Test',
                    'lname' => 'Resident',
                    'gender' => 'Male',
                    'date_of_birth' => '1990-01-01',
                    'kebele_id' => $kebele_id,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $person_id = $db->insert('persons', $person_data);
                
                if (!$person_id) {
                    throw new Exception('Failed to create person.');
                }
                
                $success_messages[] = 'Person created successfully.';
                
                // Create resident user
                $resident_data = [
                    'username' => 'resident',
                    'password' => password_hash('resident123', PASSWORD_DEFAULT),
                    'user_type' => 'resident',
                    'fname' => 'Test',
                    'lname' => 'Resident',
                    'email' => 'resident@example.com',
                    'status' => 'active',
                    'kebele_id' => $kebele_id,
                    'person_id' => $person_id,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $resident_id = $db->insert('account', $resident_data);
                
                if (!$resident_id) {
                    throw new Exception('Failed to create resident user.');
                }
                
                $success_messages[] = 'Resident user created successfully.';
                
                // Commit transaction
                $db->commit();
                
                $success_messages[] = 'All default users created successfully.';
                
            } catch (Exception $e) {
                // Rollback transaction
                $db->rollback();
                
                $error_messages[] = 'Error creating default users: ' . $e->getMessage();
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
        
        <?php if (!empty($error_messages)): ?>
            <div class="alert alert-danger">
                <h4 class="alert-heading">Errors</h4>
                <ul class="mb-0">
                    <?php foreach ($error_messages as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_messages)): ?>
            <div class="alert alert-success">
                <h4 class="alert-heading">Success</h4>
                <ul class="mb-0">
                    <?php foreach ($success_messages as $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Create Default Users</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($user_exists): ?>
                            <div class="alert alert-warning">
                                <h4 class="alert-heading">Users Already Exist</h4>
                                <p>There are already users in the system. Creating default users may cause conflicts.</p>
                                <p>If you want to proceed anyway, type YES in the confirmation field and click the button.</p>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <h4 class="alert-heading">No Users Found</h4>
                                <p>No users were found in the system. You can create default users for testing.</p>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                            
                            <div class="mb-3">
                                <label for="confirm" class="form-label">Type "YES" to confirm</label>
                                <input type="text" class="form-control" id="confirm" name="confirm" required>
                                <div class="form-text">Type "YES" (all caps) to confirm that you want to create default users.</div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Create Default Users</button>
                                <a href="view_accounts.php" class="btn btn-secondary">View Accounts</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Default Users</h5>
                    </div>
                    <div class="card-body">
                        <p>The following default users will be created:</p>
                        
                        <h6>Admin User</h6>
                        <ul>
                            <li><strong>Username:</strong> admin</li>
                            <li><strong>Password:</strong> admin123</li>
                            <li><strong>Role:</strong> admin</li>
                        </ul>
                        
                        <h6>Town Admin User</h6>
                        <ul>
                            <li><strong>Username:</strong> town_admin</li>
                            <li><strong>Password:</strong> town123</li>
                            <li><strong>Role:</strong> town_admin</li>
                            <li><strong>Town:</strong> Addis Ababa</li>
                        </ul>
                        
                        <h6>Kebele Admin User</h6>
                        <ul>
                            <li><strong>Username:</strong> kebele_admin</li>
                            <li><strong>Password:</strong> kebele123</li>
                            <li><strong>Role:</strong> kebele_admin</li>
                            <li><strong>Kebele:</strong> Bole</li>
                        </ul>
                        
                        <h6>Resident User</h6>
                        <ul>
                            <li><strong>Username:</strong> resident</li>
                            <li><strong>Password:</strong> resident123</li>
                            <li><strong>Role:</strong> resident</li>
                        </ul>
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
                            <a href="reset_password.php" class="btn btn-warning">
                                <i class="fa fa-key"></i> Reset Passwords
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
