<?php
/**
 * Check Account Table
 *
 * This script checks the account table structure and data.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Check Account Table';

// Check if user is logged in and is admin
$is_admin = false;
if (isset($session) && $session->isLoggedIn() && $session->isAdmin()) {
    $is_admin = true;
}

// Get account table structure
$table_structure = [];
try {
    $sql = "DESCRIBE account";
    $result = $db->query($sql);
    if ($result) {
        while ($row = $result->fetch()) {
            $table_structure[] = $row;
        }
    }
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}

// Get account data
$account_data = [];
try {
    $sql = "SELECT account_id, username, user_type, fname, lname, email, status FROM account";
    $account_data = $db->getRecords($sql);
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}

// Count users by role
$role_counts = [
    'admin' => 0,
    'town_admin' => 0,
    'kebele_admin' => 0,
    'resident' => 0,
    'other' => 0
];

foreach ($account_data as $account) {
    if (isset($account['user_type'])) {
        if (isset($role_counts[$account['user_type']])) {
            $role_counts[$account['user_type']]++;
        } else {
            $role_counts['other']++;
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
        pre {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="my-4"><?php echo htmlspecialchars($page_title); ?></h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Account Table Structure</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($table_structure)): ?>
                            <div class="alert alert-warning">
                                No table structure found.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Field</th>
                                            <th>Type</th>
                                            <th>Null</th>
                                            <th>Key</th>
                                            <th>Default</th>
                                            <th>Extra</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($table_structure as $column): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($column['Field']); ?></td>
                                                <td><?php echo htmlspecialchars($column['Type']); ?></td>
                                                <td><?php echo htmlspecialchars($column['Null']); ?></td>
                                                <td><?php echo htmlspecialchars($column['Key']); ?></td>
                                                <td><?php echo htmlspecialchars($column['Default'] ?? 'NULL'); ?></td>
                                                <td><?php echo htmlspecialchars($column['Extra']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">User Role Counts</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>Role</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($role_counts as $role => $count): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($role); ?></td>
                                            <td><?php echo htmlspecialchars($count); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Account Data</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($account_data)): ?>
                            <div class="alert alert-warning">
                                No account data found.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Username</th>
                                            <th>User Type</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($account_data as $account): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($account['account_id']); ?></td>
                                                <td><?php echo htmlspecialchars($account['username']); ?></td>
                                                <td><?php echo htmlspecialchars($account['user_type']); ?></td>
                                                <td><?php echo htmlspecialchars($account['fname'] . ' ' . $account['lname']); ?></td>
                                                <td><?php echo htmlspecialchars($account['email'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($account['status'] ?? ''); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card status-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="db_check.php" class="btn btn-info">Database Check</a>
                            <a href="index.php" class="btn btn-primary">Go to Homepage</a>
                            <a href="enhanced_login.php" class="btn btn-success">Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
