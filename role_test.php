<?php
/**
 * Role Test Page
 *
 * This page tests role-based access control.
 */

// Include system initialization
require_once 'includes/init.php';

// Set page title
$page_title = 'Role Test';

// Set sidebar flag
$show_sidebar = true;

// Check if user is logged in
if (!$session->isLoggedIn()) {
    redirect('enhanced_login.php?msg=login_required');
}

// Get user information
$user_id = $session->getUserId();
$user_name = $session->getUserName();
$user_type = $session->getUserType();

// Get role-specific information
$role_info = [];

if ($session->isAdmin()) {
    $role_info['role'] = 'Admin';
    $role_info['description'] = 'System administrator with full access to all features.';
    $role_info['permissions'] = [
        'Manage users',
        'Manage towns and kebeles',
        'Configure system settings',
        'View all reports',
        'Approve registrations',
        'Issue certificates',
        'Audit system activities'
    ];
} elseif ($session->isTownAdmin()) {
    $role_info['role'] = 'Town Admin';
    $role_info['description'] = 'Town administrator with access to town-level features.';
    
    // Get town information
    try {
        $sql = "SELECT t.* FROM towns t 
                JOIN account a ON t.town_id = a.town_id 
                WHERE a.account_id = ?";
        $town = $db->getRecord($sql, [$user_id]);
        
        if ($town) {
            $role_info['town'] = $town['town_name'];
        }
    } catch (Exception $e) {
        // Ignore error
    }
    
    $role_info['permissions'] = [
        'Manage kebeles in town',
        'Manage kebele admins',
        'Approve registrations',
        'Issue certificates',
        'View town reports'
    ];
} elseif ($session->isKebeleAdmin()) {
    $role_info['role'] = 'Kebele Admin';
    $role_info['description'] = 'Kebele administrator with access to kebele-level features.';
    
    // Get kebele information
    try {
        $sql = "SELECT k.*, t.town_name FROM kebeles k 
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON k.kebele_id = a.kebele_id 
                WHERE a.account_id = ?";
        $kebele = $db->getRecord($sql, [$user_id]);
        
        if ($kebele) {
            $role_info['kebele'] = $kebele['kebele_name'];
            $role_info['town'] = $kebele['town_name'];
        }
    } catch (Exception $e) {
        // Ignore error
    }
    
    $role_info['permissions'] = [
        'Verify registrations',
        'Manage residents',
        'Process certificate requests',
        'View kebele reports'
    ];
} elseif ($session->isResident()) {
    $role_info['role'] = 'Resident';
    $role_info['description'] = 'Regular user with access to resident-level features.';
    
    // Get resident information
    try {
        $sql = "SELECT p.*, k.kebele_name, t.town_name 
                FROM persons p 
                JOIN kebeles k ON p.kebele_id = k.kebele_id
                JOIN towns t ON k.town_id = t.town_id
                JOIN account a ON p.person_id = a.person_id 
                WHERE a.account_id = ?";
        $person = $db->getRecord($sql, [$user_id]);
        
        if ($person) {
            $role_info['kebele'] = $person['kebele_name'];
            $role_info['town'] = $person['town_name'];
        }
    } catch (Exception $e) {
        // Ignore error
    }
    
    $role_info['permissions'] = [
        'Submit registration applications',
        'Request certificates',
        'View own records',
        'Update personal information'
    ];
}

// Include header template
include_template('global_header', [
    'page_title' => $page_title,
    'show_sidebar' => $show_sidebar
]);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Role Test</h1>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <p><strong>User ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($session->getUserName()); ?></p>
                <p><strong>User Type:</strong> <?php echo htmlspecialchars($user_type); ?></p>
                
                <?php if (isset($role_info['town'])): ?>
                    <p><strong>Town:</strong> <?php echo htmlspecialchars($role_info['town']); ?></p>
                <?php endif; ?>
                
                <?php if (isset($role_info['kebele'])): ?>
                    <p><strong>Kebele:</strong> <?php echo htmlspecialchars($role_info['kebele']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Role Information</h5>
            </div>
            <div class="card-body">
                <h4><?php echo htmlspecialchars($role_info['role']); ?></h4>
                <p><?php echo htmlspecialchars($role_info['description']); ?></p>
                
                <h5 class="mt-3">Permissions:</h5>
                <ul>
                    <?php foreach ($role_info['permissions'] as $permission): ?>
                        <li><?php echo htmlspecialchars($permission); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Role-Based Access Tests</h5>
            </div>
            <div class="card-body">
                <h5>Admin-Only Features:</h5>
                <div class="mb-3">
                    <a href="system_settings.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isAdmin() ? 'disabled' : ''; ?>">
                        System Settings
                    </a>
                    <a href="user_management.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isAdmin() ? 'disabled' : ''; ?>">
                        User Management
                    </a>
                    <span class="badge <?php echo $session->isAdmin() ? 'bg-success' : 'bg-danger'; ?>">
                        <?php echo $session->isAdmin() ? 'Access Granted' : 'Access Denied'; ?>
                    </span>
                </div>
                
                <h5>Town Admin Features:</h5>
                <div class="mb-3">
                    <a href="town_dashboard.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isTownAdmin() && !$session->isAdmin() ? 'disabled' : ''; ?>">
                        Town Dashboard
                    </a>
                    <a href="kebele_management.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isTownAdmin() && !$session->isAdmin() ? 'disabled' : ''; ?>">
                        Kebele Management
                    </a>
                    <span class="badge <?php echo $session->isTownAdmin() || $session->isAdmin() ? 'bg-success' : 'bg-danger'; ?>">
                        <?php echo $session->isTownAdmin() || $session->isAdmin() ? 'Access Granted' : 'Access Denied'; ?>
                    </span>
                </div>
                
                <h5>Kebele Admin Features:</h5>
                <div class="mb-3">
                    <a href="kebele_dashboard.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isKebeleAdmin() && !$session->isAdmin() ? 'disabled' : ''; ?>">
                        Kebele Dashboard
                    </a>
                    <a href="resident_management.php" class="btn btn-sm btn-outline-primary <?php echo !$session->isKebeleAdmin() && !$session->isAdmin() ? 'disabled' : ''; ?>">
                        Resident Management
                    </a>
                    <span class="badge <?php echo $session->isKebeleAdmin() || $session->isAdmin() ? 'bg-success' : 'bg-danger'; ?>">
                        <?php echo $session->isKebeleAdmin() || $session->isAdmin() ? 'Access Granted' : 'Access Denied'; ?>
                    </span>
                </div>
                
                <h5>Resident Features:</h5>
                <div class="mb-3">
                    <a href="resident_dashboard.php" class="btn btn-sm btn-outline-primary">
                        Resident Dashboard
                    </a>
                    <a href="certificate_request.php" class="btn btn-sm btn-outline-primary">
                        Request Certificate
                    </a>
                    <span class="badge bg-success">
                        Access Granted
                    </span>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fa fa-home"></i> Go to Homepage
                    </a>
                    <a href="enhanced_logout.php" class="btn btn-danger">
                        <i class="fa fa-sign-out"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer template
include_template('global_footer');
?>
