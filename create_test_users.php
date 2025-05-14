<?php
/**
 * Create Test Users
 *
 * This script creates test users for each role in the system.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Create Test Users';

// Check if user is logged in and is admin
$is_admin = false;
if (isset($session) && $session->isLoggedIn() && $session->isAdmin()) {
    $is_admin = true;
}

// Initialize variables
$success_messages = [];
$error_messages = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !$security->verifyCsrfToken($_POST['csrf_token'])) {
        $error_messages[] = 'Invalid form submission. Please try again.';
    } else {
        // Get form data
        $create_admin = isset($_POST['create_admin']) && $_POST['create_admin'] === 'yes';
        $create_town_admin = isset($_POST['create_town_admin']) && $_POST['create_town_admin'] === 'yes';
        $create_kebele_admin = isset($_POST['create_kebele_admin']) && $_POST['create_kebele_admin'] === 'yes';
        $create_resident = isset($_POST['create_resident']) && $_POST['create_resident'] === 'yes';
        
        // Create test users
        if ($create_admin) {
            try {
                // Check if admin user already exists
                $sql = "SELECT COUNT(*) as count FROM account WHERE user_type = 'admin'";
                $result = $db->getRecord($sql);
                
                if ($result && $result['count'] > 0) {
                    $error_messages[] = 'Admin user already exists.';
                } else {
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
                    
                    $result = $db->insert('account', $admin_data);
                    
                    if ($result) {
                        $success_messages[] = 'Admin user created successfully.';
                    } else {
                        $error_messages[] = 'Failed to create admin user.';
                    }
                }
            } catch (Exception $e) {
                $error_messages[] = 'Error creating admin user: ' . $e->getMessage();
            }
        }
        
        if ($create_town_admin) {
            try {
                // Check if town admin user already exists
                $sql = "SELECT COUNT(*) as count FROM account WHERE user_type = 'town_admin'";
                $result = $db->getRecord($sql);
                
                if ($result && $result['count'] > 0) {
                    $error_messages[] = 'Town admin user already exists.';
                } else {
                    // Create town
                    $town_data = [
                        'town_name' => 'Test Town',
                        'region' => 'Test Region',
                        'zone' => 'Test Zone',
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                    
                    $town_id = $db->insert('towns', $town_data);
                    
                    if ($town_id) {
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
                        
                        $result = $db->insert('account', $town_admin_data);
                        
                        if ($result) {
                            $success_messages[] = 'Town admin user created successfully.';
                        } else {
                            $error_messages[] = 'Failed to create town admin user.';
                        }
                    } else {
                        $error_messages[] = 'Failed to create town.';
                    }
                }
            } catch (Exception $e) {
                $error_messages[] = 'Error creating town admin user: ' . $e->getMessage();
            }
        }
        
        if ($create_kebele_admin) {
            try {
                // Check if kebele admin user already exists
                $sql = "SELECT COUNT(*) as count FROM account WHERE user_type = 'kebele_admin'";
                $result = $db->getRecord($sql);
                
                if ($result && $result['count'] > 0) {
                    $error_messages[] = 'Kebele admin user already exists.';
                } else {
                    // Get town ID
                    $sql = "SELECT town_id FROM towns LIMIT 1";
                    $town = $db->getRecord($sql);
                    
                    if (!$town) {
                        $error_messages[] = 'No town found. Please create a town first.';
                    } else {
                        // Create kebele
                        $kebele_data = [
                            'kebele_name' => 'Test Kebele',
                            'town_id' => $town['town_id'],
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        $kebele_id = $db->insert('kebeles', $kebele_data);
                        
                        if ($kebele_id) {
                            // Create kebele admin user
                            $kebele_admin_data = [
                                'username' => 'kebele_admin',
                                'password' => password_hash('kebele123', PASSWORD_DEFAULT),
                                'user_type' => 'kebele_admin',
                                'fname' => 'Kebele',
                                'lname' => 'Administrator',
                                'email' => 'kebele@example.com',
                                'status' => 'active',
                                'town_id' => $town['town_id'],
                                'kebele_id' => $kebele_id,
                                'created_at' => date('Y-m-d H:i:s')
                            ];
                            
                            $result = $db->insert('account', $kebele_admin_data);
                            
                            if ($result) {
                                $success_messages[] = 'Kebele admin user created successfully.';
                            } else {
                                $error_messages[] = 'Failed to create kebele admin user.';
                            }
                        } else {
                            $error_messages[] = 'Failed to create kebele.';
                        }
                    }
                }
            } catch (Exception $e) {
                $error_messages[] = 'Error creating kebele admin user: ' . $e->getMessage();
            }
        }
        
        if ($create_resident) {
            try {
                // Check if resident user already exists
                $sql = "SELECT COUNT(*) as count FROM account WHERE user_type = 'resident'";
                $result = $db->getRecord($sql);
                
                if ($result && $result['count'] > 0) {
                    $error_messages[] = 'Resident user already exists.';
                } else {
                    // Get kebele ID
                    $sql = "SELECT kebele_id FROM kebeles LIMIT 1";
                    $kebele = $db->getRecord($sql);
                    
                    if (!$kebele) {
                        $error_messages[] = 'No kebele found. Please create a kebele first.';
                    } else {
                        // Create person
                        $person_data = [
                            'fname' => 'Test',
                            'lname' => 'Resident',
                            'gender' => 'Male',
                            'date_of_birth' => '1990-01-01',
                            'kebele_id' => $kebele['kebele_id'],
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        $person_id = $db->insert('persons', $person_data);
                        
                        if ($person_id) {
                            // Create resident user
                            $resident_data = [
                                'username' => 'resident',
                                'password' => password_hash('resident123', PASSWORD_DEFAULT),
                                'user_type' => 'resident',
                                'fname' => 'Test',
                                'lname' => 'Resident',
                                'email' => 'resident@example.com',
                                'status' => 'active',
                                'kebele_id' => $kebele['kebele_id'],
                                'person_id' => $person_id,
                                'created_at' => date('Y-m-d H:i:s')
                            ];
                            
                            $result = $db->insert('account', $resident_data);
                            
                            if ($result) {
                                $success_messages[] = 'Resident user created successfully.';
                            } else {
                                $error_messages[] = 'Failed to create resident user.';
                            }
                        } else {
                            $error_messages[] = 'Failed to create person.';
                        }
                    }
                }
            } catch (Exception $e) {
                $error_messages[] = 'Error creating resident user: ' . $e->getMessage();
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
        .status-card {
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
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Create Test Users</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="create_admin" name="create_admin" value="yes">
                        <label class="form-check-label" for="create_admin">
                            Create Admin User (Username: admin, Password: admin123)
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="create_town_admin" name="create_town_admin" value="yes">
                        <label class="form-check-label" for="create_town_admin">
                            Create Town Admin User (Username: town_admin, Password: town123)
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="create_kebele_admin" name="create_kebele_admin" value="yes">
                        <label class="form-check-label" for="create_kebele_admin">
                            Create Kebele Admin User (Username: kebele_admin, Password: kebele123)
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="create_resident" name="create_resident" value="yes">
                        <label class="form-check-label" for="create_resident">
                            Create Resident User (Username: resident, Password: resident123)
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-user-plus"></i> Create Selected Users
                        </button>
                        <a href="check_accounts.php" class="btn btn-secondary">
                            <i class="fa fa-list"></i> Check Accounts
                        </a>
                        <a href="index.php" class="btn btn-info">
                            <i class="fa fa-home"></i> Go to Homepage
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
