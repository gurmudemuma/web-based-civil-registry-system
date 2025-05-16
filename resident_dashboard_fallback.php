<?php
/**
 * Resident Dashboard Fallback
 */
require_once "includes/init.php";

// Set page title
$page_title = "Resident Dashboard";

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect("login_page.php?msg=login_required");
}

// Check if user is a resident
if ($session->getUserType() !== 'resident') {
    redirect("index.php?msg=access_denied");
}

// Get user data
$user = $session->getUserData();

// Get kebele and town information
$kebele_id = $user['kebele_id'] ?? 0;
$town_id = $user['town_id'] ?? 0;
$kebele_name = "Unknown Kebele";
$town_name = "Unknown Town";

try {
    if ($kebele_id) {
        $sql = "SELECT k.*, t.town_name FROM kebeles k 
                LEFT JOIN towns t ON k.town_id = t.town_id 
                WHERE k.kebele_id = ?";
        $kebele = $db->getRecord($sql, [$kebele_id]);
        if ($kebele) {
            $kebele_name = $kebele['kebele_name'];
            $town_name = $kebele['town_name'];
        }
    }
} catch (Exception $e) {
    log_error("Error fetching kebele information: " . $e->getMessage());
}

// Get birth records for this resident
$birth_records = [];
try {
    $sql = "SELECT * FROM birth_records WHERE account_id = ? ORDER BY date_registered DESC";
    $birth_records = $db->getRecords($sql, [$user['account_id']]);
} catch (Exception $e) {
    log_error("Error fetching birth records: " . $e->getMessage());
}

// Get death records for this resident's family
$death_records = [];
try {
    $sql = "SELECT * FROM death_records WHERE account_id = ? ORDER BY date_registered DESC";
    $death_records = $db->getRecords($sql, [$user['account_id']]);
} catch (Exception $e) {
    log_error("Error fetching death records: " . $e->getMessage());
}

// Get marriage records for this resident
$marriage_records = [];
try {
    $sql = "SELECT * FROM marriage_records WHERE husband_id = ? OR wife_id = ? ORDER BY date_registered DESC";
    $marriage_records = $db->getRecords($sql, [$user['account_id'], $user['account_id']]);
} catch (Exception $e) {
    log_error("Error fetching marriage records: " . $e->getMessage());
}

// Get divorce records for this resident
$divorce_records = [];
try {
    $sql = "SELECT * FROM divorce_records WHERE husband_id = ? OR wife_id = ? ORDER BY date_registered DESC";
    $divorce_records = $db->getRecords($sql, [$user['account_id'], $user['account_id']]);
} catch (Exception $e) {
    log_error("Error fetching divorce records: " . $e->getMessage());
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
        body { padding-top: 20px; }
        .navbar { 
            margin-bottom: 20px; 
            background: linear-gradient(135deg, #1e5799, #2989d8, #207cca) !important;
        }
        .card { 
            margin-bottom: 20px; 
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php"><?php echo SYSTEM_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="resident_dashboard_fallback.php">Dashboard</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="recordsDropdown" role="button" data-toggle="dropdown">
                            My Records
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="my_birth_records.php">Birth Records</a>
                            <a class="dropdown-item" href="my_death_records.php">Death Records</a>
                            <a class="dropdown-item" href="my_marriage_records.php">Marriage Records</a>
                            <a class="dropdown-item" href="my_divorce_records.php">Divorce Records</a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="request_certificate.php">Request Certificate</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                            <?php echo htmlspecialchars($session->getUserName()); ?>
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
        <div class="alert alert-warning">
            <strong>Notice:</strong> You are viewing the fallback dashboard. The template system may have encountered an error.
        </div>
        
        <h1>Welcome, <?php echo htmlspecialchars($user["fname"] . " " . $user["lname"]); ?></h1>
        <p class="lead">This is your resident dashboard for <?php echo htmlspecialchars($kebele_name); ?> in <?php echo htmlspecialchars($town_name); ?>.</p>
        
        <div class="row">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Kebele</h5>
                        <h2><?php echo htmlspecialchars($kebele_name); ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Birth Records</h5>
                        <h2><?php echo count($birth_records); ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Marriage Records</h5>
                        <h2><?php echo count($marriage_records); ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Death Records</h5>
                        <h2><?php echo count($death_records); ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="request_birth_certificate.php" class="btn btn-lg btn-block btn-outline-success">
                                    <i class="fa fa-child fa-2x mb-2"></i><br>
                                    Request Birth Certificate
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="request_marriage_certificate.php" class="btn btn-lg btn-block btn-outline-info">
                                    <i class="fa fa-heart fa-2x mb-2"></i><br>
                                    Request Marriage Certificate
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="request_death_certificate.php" class="btn btn-lg btn-block btn-outline-warning">
                                    <i class="fa fa-heartbeat fa-2x mb-2"></i><br>
                                    Request Death Certificate
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="profile.php" class="btn btn-lg btn-block btn-outline-primary">
                                    <i class="fa fa-user fa-2x mb-2"></i><br>
                                    Update Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">My Recent Records</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($birth_records) && empty($marriage_records) && empty($death_records)): ?>
                            <p class="text-muted">No records found.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach (array_slice($birth_records, 0, 3) as $record): ?>
                                    <a href="view_birth_record.php?id=<?php echo $record['record_id']; ?>" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1">Birth Record</h5>
                                            <small><?php echo date('M d, Y', strtotime($record['date_registered'])); ?></small>
                                        </div>
                                        <p class="mb-1">Child: <?php echo htmlspecialchars($record['child_name'] ?? 'Unknown'); ?></p>
                                    </a>
                                <?php endforeach; ?>
                                
                                <?php foreach (array_slice($marriage_records, 0, 3) as $record): ?>
                                    <a href="view_marriage_record.php?id=<?php echo $record['record_id']; ?>" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1">Marriage Record</h5>
                                            <small><?php echo date('M d, Y', strtotime($record['date_registered'])); ?></small>
                                        </div>
                                        <p class="mb-1">Marriage Date: <?php echo date('M d, Y', strtotime($record['marriage_date'] ?? 'Unknown')); ?></p>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Certificate Requests</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">No pending certificate requests.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer mt-5 py-3 bg-light">
        <div class="container">
            <span class="text-muted">© <?php echo date("Y"); ?> <?php echo SYSTEM_NAME; ?></span>
        </div>
    </footer>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
