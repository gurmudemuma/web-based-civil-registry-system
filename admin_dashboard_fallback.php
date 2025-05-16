<?php
/**
 * Admin Dashboard Fallback
 *
 * This is a simple fallback dashboard for admin users when the template system fails.
 */

// Include initialization file
require_once 'includes/init.php';

// Set page title
$page_title = "Admin Dashboard";

// Check if user is logged in and is an admin
if (!$session->isLoggedIn()) {
    redirect('login_page.php?msg=login_required');
}

if (!$session->isAdmin()) {
    redirect('index.php?msg=access_denied');
}

// Get user data
$user = $session->getUserData();

// Get system status
$system_status = check_system_status();

// Get user statistics
$user_stats = [
    'total' => 0,
    'admin' => 0,
    'town_admin' => 0,
    'kebele_admin' => 0,
    'resident' => 0
];

try {
    $sql = "SELECT user_type, COUNT(*) as count FROM account GROUP BY user_type";
    $results = $db->getRecords($sql);

    if ($results) {
        foreach ($results as $result) {
            $user_stats[$result['user_type']] = $result['count'];
            $user_stats['total'] += $result['count'];
        }
    }
} catch (Exception $e) {
    log_error("Error fetching user statistics: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SYSTEM_NAME; ?></title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 20px;
        }
        .navbar {
            margin-bottom: 20px;
            background: linear-gradient(135deg, #1e5799, #2989d8, #207cca) !important;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .navbar-dark .navbar-nav .nav-link {
            color: rgba(255,255,255,0.9);
        }
        .alert-container {
            margin-top: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><?php echo SYSTEM_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="user_management.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="town_management.php">Towns</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kebele_management.php">Kebeles</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="system_config.php">System</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                            <i class="fa fa-user"></i> <?php echo htmlspecialchars($user['username']); ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="profile.php">Profile</a>
                            <a class="dropdown-item" href="change_password.php">Change Password</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-warning">
                    <strong>Notice:</strong> You are viewing the fallback dashboard. The template system may have encountered an error.
                    <a href="fix_login_issues.php" class="alert-link">Click here to fix system issues</a>.
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <h1>Welcome, <?php echo htmlspecialchars($user['fname'] . ' ' . $user['lname']); ?></h1>
                <p class="lead">This is the admin dashboard for the Civil and Vital Event Registration System.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Users</h5>
                        <h2><?php echo $user_stats['total']; ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Town Admins</h5>
                        <h2><?php echo $user_stats['town_admin']; ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Kebele Admins</h5>
                        <h2><?php echo $user_stats['kebele_admin']; ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Residents</h5>
                        <h2><?php echo $user_stats['resident']; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">System Status</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Database Connection
                                <?php if ($system_status['database']): ?>
                                    <span class="badge badge-success">Connected</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Disconnected</span>
                                <?php endif; ?>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Session Management
                                <?php if ($system_status['session']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Logs Directory
                                <?php if ($system_status['logs_writable']): ?>
                                    <span class="badge badge-success">Writable</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Not Writable</span>
                                <?php endif; ?>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Uploads Directory
                                <?php if ($system_status['uploads_writable']): ?>
                                    <span class="badge badge-success">Writable</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Not Writable</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <a href="fix_login_issues.php" class="btn btn-lg btn-block btn-warning">
                                    <i class="fa fa-wrench"></i> Fix Login Issues
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="db_rebuild.php" class="btn btn-lg btn-block btn-danger">
                                    <i class="fa fa-database"></i> Rebuild Database
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="user_management.php" class="btn btn-lg btn-block btn-primary">
                                    <i class="fa fa-users"></i> Manage Users
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="system_logs.php" class="btn btn-lg btn-block btn-info">
                                    <i class="fa fa-list"></i> View Logs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer mt-5 py-3 bg-light">
        <div class="container">
            <span class="text-muted">© <?php echo date('Y'); ?> <?php echo SYSTEM_NAME; ?> - <?php echo SYSTEM_DESCRIPTION; ?></span>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
