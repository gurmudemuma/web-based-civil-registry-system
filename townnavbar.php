<?php
/**
 * Town Navigation Bar
 *
 * This file provides the navigation bar for town administrators.
 */

// Include system initialization if not already included
if (!defined('SYSTEM_NAME')) {
    require_once 'includes/init.php';
}

// Check if user is logged in and is a town admin
if (!isset($session) || !$session->isLoggedIn() || !$session->isTownAdmin()) {
    redirect('login_page.php?msg=unauthorized');
}

// Get user information
$user_id = $session->getUserId();
$user_name = $session->getUserName();
$user_type = $session->getUserType();

// Get town information
try {
    $sql = "SELECT t.* FROM towns t 
            JOIN account a ON t.town_id = a.town_id 
            WHERE a.account_id = ?";
    $town = $db->getRecord($sql, [$user_id]);
} catch (Exception $e) {
    log_error("Error retrieving town information: " . $e->getMessage());
    $town = null;
}

// Get notification count
try {
    $sql = "SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = 0";
    $notification_result = $db->getRecord($sql, [$user_id]);
    $notification_count = $notification_result ? $notification_result['count'] : 0;
} catch (Exception $e) {
    log_error("Error retrieving notification count: " . $e->getMessage());
    $notification_count = 0;
}

// Determine active page
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-default navbar-static-top" role="navigation" style="margin-bottom: 0">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
            <span class="sr-only">Toggle navigation</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>
        <a class="navbar-brand" href="town_dashboard.php">
            <?php echo SYSTEM_NAME; ?> - Town Administration
            <?php if ($town): ?>
                <small>(<?php echo htmlspecialchars($town['town_name']); ?>)</small>
            <?php endif; ?>
        </a>
    </div>

    <ul class="nav navbar-top-links navbar-right">
        <li class="dropdown">
            <a class="dropdown-toggle" data-toggle="dropdown" href="#">
                <i class="fa fa-bell fa-fw"></i> 
                <?php if ($notification_count > 0): ?>
                    <span class="badge badge-danger"><?php echo $notification_count; ?></span>
                <?php endif; ?>
                <i class="fa fa-caret-down"></i>
            </a>
            <ul class="dropdown-menu dropdown-notifications">
                <li class="dropdown-header">
                    You have <?php echo $notification_count; ?> new notifications
                </li>
                <li class="divider"></li>
                <?php
                try {
                    $sql = "SELECT * FROM notifications 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT 5";
                    $notifications = $db->getRecords($sql, [$user_id]);
                    
                    if (empty($notifications)) {
                        echo '<li><a href="#"><em>No new notifications</em></a></li>';
                    } else {
                        foreach ($notifications as $notification) {
                            $icon_class = 'fa-info-circle text-info';
                            if (strpos(strtolower($notification['title']), 'approve') !== false) {
                                $icon_class = 'fa-check-circle text-success';
                            } elseif (strpos(strtolower($notification['title']), 'reject') !== false) {
                                $icon_class = 'fa-times-circle text-danger';
                            } elseif (strpos(strtolower($notification['title']), 'pending') !== false) {
                                $icon_class = 'fa-clock-o text-warning';
                            }
                            
                            echo '<li>';
                            echo '<a href="notifications.php?id=' . $notification['notification_id'] . '">';
                            echo '<div>';
                            echo '<i class="fa ' . $icon_class . ' fa-fw"></i> ' . htmlspecialchars($notification['title']);
                            echo '<span class="pull-right text-muted small">' . date('M d, H:i', strtotime($notification['created_at'])) . '</span>';
                            echo '</div>';
                            echo '</a>';
                            echo '</li>';
                        }
                    }
                } catch (Exception $e) {
                    log_error("Error retrieving notifications: " . $e->getMessage());
                    echo '<li><a href="#"><em>Error loading notifications</em></a></li>';
                }
                ?>
                <li class="divider"></li>
                <li>
                    <a class="text-center" href="notifications.php">
                        <strong>See All Notifications</strong>
                        <i class="fa fa-angle-right"></i>
                    </a>
                </li>
            </ul>
        </li>
        
        <li class="dropdown">
            <a class="dropdown-toggle" data-toggle="dropdown" href="#">
                <i class="fa fa-user fa-fw"></i> <?php echo htmlspecialchars($user_name); ?> <i class="fa fa-caret-down"></i>
            </a>
            <ul class="dropdown-menu dropdown-user">
                <li><a href="profile.php"><i class="fa fa-user fa-fw"></i> User Profile</a></li>
                <li><a href="system_settings.php"><i class="fa fa-gear fa-fw"></i> Settings</a></li>
                <li class="divider"></li>
                <li><a href="enhanced_logout.php"><i class="fa fa-sign-out fa-fw"></i> Logout</a></li>
            </ul>
        </li>
    </ul>

    <div class="navbar-default sidebar" role="navigation">
        <div class="sidebar-nav navbar-collapse">
            <ul class="nav" id="side-menu">
                <li>
                    <a href="town_dashboard.php" class="<?php echo $current_page == 'town_dashboard.php' ? 'active' : ''; ?>">
                        <i class="fa fa-dashboard fa-fw"></i> Dashboard
                    </a>
                </li>
                
                <li>
                    <a href="#" class="<?php echo in_array($current_page, ['birth_registration_form.php', 'death_registration_form.php', 'marriage_registration_form.php', 'divorce_registration_form.php']) ? 'active' : ''; ?>">
                        <i class="fa fa-file-text fa-fw"></i> Registrations<span class="fa arrow"></span>
                    </a>
                    <ul class="nav nav-second-level">
                        <li>
                            <a href="birth_registration_form.php" class="<?php echo $current_page == 'birth_registration_form.php' ? 'active' : ''; ?>">
                                <i class="fa fa-child fa-fw"></i> Birth Registration
                            </a>
                        </li>
                        <li>
                            <a href="death_registration_form.php" class="<?php echo $current_page == 'death_registration_form.php' ? 'active' : ''; ?>">
                                <i class="fa fa-plus-square fa-fw"></i> Death Registration
                            </a>
                        </li>
                        <li>
                            <a href="marriage_registration_form.php" class="<?php echo $current_page == 'marriage_registration_form.php' ? 'active' : ''; ?>">
                                <i class="fa fa-heart fa-fw"></i> Marriage Registration
                            </a>
                        </li>
                        <li>
                            <a href="divorce_registration_form.php" class="<?php echo $current_page == 'divorce_registration_form.php' ? 'active' : ''; ?>">
                                <i class="fa fa-chain-broken fa-fw"></i> Divorce Registration
                            </a>
                        </li>
                    </ul>
                </li>
                
                <li>
                    <a href="#" class="<?php echo in_array($current_page, ['pending_approvals.php', 'approved_registrations.php', 'rejected_registrations.php']) ? 'active' : ''; ?>">
                        <i class="fa fa-check-square-o fa-fw"></i> Approvals<span class="fa arrow"></span>
                    </a>
                    <ul class="nav nav-second-level">
                        <li>
                            <a href="pending_approvals.php" class="<?php echo $current_page == 'pending_approvals.php' ? 'active' : ''; ?>">
                                <i class="fa fa-clock-o fa-fw"></i> Pending Approvals
                            </a>
                        </li>
                        <li>
                            <a href="approved_registrations.php" class="<?php echo $current_page == 'approved_registrations.php' ? 'active' : ''; ?>">
                                <i class="fa fa-check fa-fw"></i> Approved Registrations
                            </a>
                        </li>
                        <li>
                            <a href="rejected_registrations.php" class="<?php echo $current_page == 'rejected_registrations.php' ? 'active' : ''; ?>">
                                <i class="fa fa-times fa-fw"></i> Rejected Registrations
                            </a>
                        </li>
                    </ul>
                </li>
                
                <li>
                    <a href="#" class="<?php echo in_array($current_page, ['certificate_management.php', 'certificate_requests.php', 'issued_certificates.php']) ? 'active' : ''; ?>">
                        <i class="fa fa-certificate fa-fw"></i> Certificates<span class="fa arrow"></span>
                    </a>
                    <ul class="nav nav-second-level">
                        <li>
                            <a href="certificate_requests.php" class="<?php echo $current_page == 'certificate_requests.php' ? 'active' : ''; ?>">
                                <i class="fa fa-list fa-fw"></i> Certificate Requests
                            </a>
                        </li>
                        <li>
                            <a href="issued_certificates.php" class="<?php echo $current_page == 'issued_certificates.php' ? 'active' : ''; ?>">
                                <i class="fa fa-file-text-o fa-fw"></i> Issued Certificates
                            </a>
                        </li>
                        <li>
                            <a href="certificate_management.php" class="<?php echo $current_page == 'certificate_management.php' ? 'active' : ''; ?>">
                                <i class="fa fa-cogs fa-fw"></i> Certificate Management
                            </a>
                        </li>
                    </ul>
                </li>
                
                <li>
                    <a href="kebele_management.php" class="<?php echo $current_page == 'kebele_management.php' ? 'active' : ''; ?>">
                        <i class="fa fa-building fa-fw"></i> Kebele Management
                    </a>
                </li>
                
                <li>
                    <a href="user_management.php" class="<?php echo $current_page == 'user_management.php' ? 'active' : ''; ?>">
                        <i class="fa fa-users fa-fw"></i> User Management
                    </a>
                </li>
                
                <li>
                    <a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <i class="fa fa-bar-chart-o fa-fw"></i> Reports
                    </a>
                </li>
                
                <li>
                    <a href="admin_contact_messages.php" class="<?php echo $current_page == 'admin_contact_messages.php' ? 'active' : ''; ?>">
                        <i class="fa fa-envelope fa-fw"></i> Contact Messages
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
