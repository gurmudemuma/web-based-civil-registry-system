<!DOCTYPE html>
<html>
<head>
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' . SYSTEM_NAME : SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/modern-business.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <link href="css/global-styles.css" rel="stylesheet">
    <link href="css/custom-fixes.css" rel="stylesheet">
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link href="<?php echo htmlspecialchars($css); ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
    <style>
        /* Enhanced Header Styles */
        .navbar {
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            padding: 0.8rem 1.8rem;
            background: linear-gradient(135deg, #1e5799, #2989d8, #207cca) !important;
            border-bottom: 3px solid rgba(255,255,255,0.2);
            overflow: hidden;
        }
        .navbar-brand {
            padding: 5px 15px;
            font-weight: 700;
            font-size: 1.8rem;
            letter-spacing: 0.8px;
            margin-right: 30px;
        }
        .navbar-dark .navbar-brand {
            color: #ffffff;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }
        .navbar-dark .navbar-nav .nav-link {
            color: rgba(255,255,255,0.9);
            font-weight: 600;
            padding: 0.9rem 1.4rem;
            margin: 0 8px;
            transition: all 0.3s ease;
            border-radius: 6px;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }
        .navbar-dark .navbar-nav .nav-link:hover {
            color: #ffffff;
            background-color: rgba(255,255,255,0.15);
            transform: translateY(-2px);
        }
        .navbar-dark .navbar-nav .active > .nav-link {
            color: #ffffff;
            background-color: rgba(255,255,255,0.2);
            border-bottom: 3px solid #ffffff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .dropdown-menu {
            border-radius: 0.25rem;
            box-shadow: 0 3px 6px rgba(0,0,0,0.16);
            border: none;
            margin-top: 0.5rem;
        }
        .dropdown-item {
            padding: 0.7rem 1.5rem;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            margin: 2px 0;
        }
        .dropdown-item:hover {
            background-color: #f1f8ff;
            border-left: 3px solid #007bff;
            transform: translateX(5px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            color: #007bff;
            font-weight: 500;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
        .main-content {
            min-height: 500px;
            padding: 30px 0;
        }
        .footer {
            background-color: #f5f5f5;
            padding: 20px 0;
            margin-top: 20px;
            border-top: 1px solid #e5e5e5;
        }
        .alert-container {
            margin-top: 20px;
        }

        /* Sidebar Styles */
        .sidebar {
            background-color: #f8f9fa;
            border-right: 1px solid #e9ecef;
            min-height: calc(100vh - 56px);
            padding-top: 20px;
            box-shadow: inset -1px 0 0 rgba(0,0,0,.1);
        }
        .sidebar .nav-link {
            color: #333;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover {
            background-color: #e9ecef;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background-color: #007bff;
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .sidebar .nav-header {
            font-weight: bold;
            padding: 10px 15px;
            color: #6c757d;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            margin-top: 10px;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* User Info and Notification Styles */
        .notification-badge {
            position: relative;
            top: -10px;
            left: -5px;
            font-size: 0.7rem;
        }
        .user-info {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            margin-bottom: 15px;
            background-color: rgba(0,123,255,0.05);
            border-radius: 4px;
        }
        .user-info .user-name {
            font-weight: bold;
            margin-bottom: 5px;
            color: #343a40;
        }
        .user-info .user-role {
            color: #6c757d;
            font-size: 0.9rem;
            font-style: italic;
        }

        /* Login Button Styles */
        .login-btn {
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            background-color: white !important;
            color: #007bff !important;
        }
    </style>
    <?php if (isset($additional_head)): ?>
        <?php echo $additional_head; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <!-- Navbar toggler for mobile -->
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <?php
            // Get system logo from settings
            $logo_path = 'images/logo.png'; // Default logo
            if (isset($db) && is_object($db)) {
                try {
                    $logo_setting = $db->getRecord("SELECT setting_value FROM system_settings WHERE setting_key = 'system_logo'");
                    if ($logo_setting && !empty($logo_setting['setting_value'])) {
                        $logo_path = 'uploads/' . $logo_setting['setting_value'];
                    }
                } catch (Exception $e) {
                    // Use default logo
                }
            }
            ?>

            <!-- Logo on left -->
            <a class="navbar-brand" href="index.php">
                <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="<?php echo SYSTEM_NAME; ?>" style="height: 50px; vertical-align: middle;">
            </a>

            <!-- Navigation items -->
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <!-- Left navigation items -->
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="index.php"><i class="fa fa-home fa-lg"></i> Home</a>
                    </li>
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'about_system.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="about_system.php"><i class="fa fa-info-circle fa-lg"></i> About</a>
                    </li>
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="contact.php"><i class="fa fa-envelope fa-lg"></i> Contact</a>
                    </li>
                </ul>

                <!-- Centered system name -->
                <div class="navbar-brand mx-auto text-center d-none d-lg-block">
                    <span style="display: inline-block; background-color: rgba(255,255,255,0.3); padding: 8px 15px; border-radius: 8px; box-shadow: 0 3px 8px rgba(0,0,0,0.2); font-size: 1.4rem; font-weight: 600; letter-spacing: 1px; vertical-align: middle;"><?php echo SYSTEM_DESCRIPTION; ?></span>
                </div>

                <!-- Right navigation items -->
                <ul class="navbar-nav ml-auto">

                    <?php if (isset($session) && $session->isLoggedIn()): ?>
                        <?php if (isset($session) && $session->isAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="admin_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php elseif (isset($session) && $session->isTownAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'town_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="town_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php elseif (isset($session) && $session->isKebeleAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'kebele_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="kebele_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'resident_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="resident_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="registrationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-file-text fa-lg"></i> Registrations
                            </a>
                            <div class="dropdown-menu" aria-labelledby="registrationDropdown">
                                <a class="dropdown-item" href="birth_registration.php"><i class="fa fa-child text-primary"></i> Birth Registration</a>
                                <a class="dropdown-item" href="death_registration.php"><i class="fa fa-plus-square text-danger"></i> Death Registration</a>
                                <a class="dropdown-item" href="marriage_registration.php"><i class="fa fa-heart text-success"></i> Marriage Registration</a>
                                <a class="dropdown-item" href="divorce_registration.php"><i class="fa fa-chain-broken text-warning"></i> Divorce Registration</a>
                            </div>
                        </li>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="certificatesDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-certificate fa-lg"></i> Certificates
                            </a>
                            <div class="dropdown-menu" aria-labelledby="certificatesDropdown">
                                <a class="dropdown-item" href="certificate.php?type=birth"><i class="fa fa-child text-primary"></i> Birth Certificate</a>
                                <a class="dropdown-item" href="certificate.php?type=death"><i class="fa fa-plus-square text-danger"></i> Death Certificate</a>
                                <a class="dropdown-item" href="certificate.php?type=marriage"><i class="fa fa-heart text-success"></i> Marriage Certificate</a>
                                <a class="dropdown-item" href="certificate.php?type=divorce"><i class="fa fa-chain-broken text-warning"></i> Divorce Certificate</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="certificate.php"><i class="fa fa-certificate"></i> Generate Certificate</a>
                                <?php if (isset($session) && ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin())): ?>
                                    <a class="dropdown-item" href="certificate_management.php"><i class="fa fa-cogs"></i> Manage Certificates</a>
                                <?php endif; ?>
                            </div>
                        </li>

                        <?php if (isset($session) && ($session->isAdmin() || $session->isTownAdmin())): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-cogs fa-lg"></i> Administration
                                </a>
                                <div class="dropdown-menu" aria-labelledby="adminDropdown">
                                    <a class="dropdown-item" href="user_management.php"><i class="fa fa-users"></i> User Management</a>
                                    <a class="dropdown-item" href="town_management.php"><i class="fa fa-building"></i> Town Management</a>
                                    <a class="dropdown-item" href="kebele_management.php"><i class="fa fa-map-marker"></i> Kebele Management</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="reports.php"><i class="fa fa-bar-chart"></i> Reports</a>
                                    <a class="dropdown-item" href="system_logs.php"><i class="fa fa-list"></i> System Logs</a>
                                    <?php if (isset($session) && $session->isAdmin()): ?>
                                        <a class="dropdown-item" href="system_settings.php"><i class="fa fa-wrench"></i> System Settings</a>
                                        <a class="dropdown-item" href="system_test.php"><i class="fa fa-check-square"></i> System Test</a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Login/User Menu -->
                    <?php if (isset($session) && $session->isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fa fa-bell"></i>
                                <span class="badge badge-danger notification-badge">0</span>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-user-circle"></i> <?php echo htmlspecialchars($session->getUserName()); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="profile.php">My Profile</a>
                                <a class="dropdown-item" href="change_password.php">Change Password</a>
                                <a class="dropdown-item" href="session_management.php">Session Management</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="enhanced_logout.php">Logout</a>
                            </div>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light login-btn" href="login_page.php" style="border: 2px solid white; border-radius: 20px; padding: 8px 20px; margin-left: 10px; font-weight: bold;">
                                <i class="fa fa-sign-in"></i> Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <!-- End of Navigation -->

    <!-- Page Content -->
    <div class="container-fluid main-content">
        <div class="row">
            <?php if (isset($session) && $session->isLoggedIn() && isset($show_sidebar) && $show_sidebar): ?>
                <!-- Sidebar -->
                <div class="col-md-3 col-lg-2 d-none d-md-block sidebar">
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($session->getUserName()); ?></div>
                        <div class="user-role"><?php echo htmlspecialchars(ucfirst($session->getUserType())); ?></div>
                    </div>

                    <ul class="nav flex-column">
                        <?php if (isset($session) && $session->isAdmin()): ?>
                            <!-- Admin Sidebar -->
                            <li class="nav-header">Administration</li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>" href="admin_dashboard.php">
                                    <i class="fa fa-dashboard"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'user_management.php' ? 'active' : ''; ?>" href="user_management.php">
                                    <i class="fa fa-users"></i> User Management
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'system_settings.php' ? 'active' : ''; ?>" href="system_settings.php">
                                    <i class="fa fa-cogs"></i> System Settings
                                </a>
                            </li>

                        <?php elseif (isset($session) && $session->isTownAdmin()): ?>
                            <!-- Town Admin Sidebar -->
                            <li class="nav-header">Town Administration</li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'town_dashboard.php' ? 'active' : ''; ?>" href="town_dashboard.php">
                                    <i class="fa fa-dashboard"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kebele_management.php' ? 'active' : ''; ?>" href="kebele_management.php">
                                    <i class="fa fa-building"></i> Kebele Management
                                </a>
                            </li>

                        <?php elseif (isset($session) && $session->isKebeleAdmin()): ?>
                            <!-- Kebele Admin Sidebar -->
                            <li class="nav-header">Kebele Administration</li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kebele_dashboard.php' ? 'active' : ''; ?>" href="kebele_dashboard.php">
                                    <i class="fa fa-dashboard"></i> Dashboard
                                </a>
                            </li>

                        <?php else: ?>
                            <!-- Resident Sidebar -->
                            <li class="nav-header">My Account</li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'resident_dashboard.php' ? 'active' : ''; ?>" href="resident_dashboard.php">
                                    <i class="fa fa-dashboard"></i> Dashboard
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- Common Sidebar Items -->
                        <li class="nav-header">Registrations</li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration.php' ? 'active' : ''; ?>" href="birth_registration.php">
                                <i class="fa fa-child"></i> Birth Registration
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration.php' ? 'active' : ''; ?>" href="death_registration.php">
                                <i class="fa fa-plus-square"></i> Death Registration
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration.php' ? 'active' : ''; ?>" href="marriage_registration.php">
                                <i class="fa fa-heart"></i> Marriage Registration
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration.php' ? 'active' : ''; ?>" href="divorce_registration.php">
                                <i class="fa fa-chain-broken"></i> Divorce Registration
                            </a>
                        </li>

                        <li class="nav-header">Certificates</li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'certificate.php' ? 'active' : ''; ?>" href="certificate.php">
                                <i class="fa fa-certificate"></i> Generate Certificate
                            </a>
                        </li>
                        <?php if (isset($session) && ($session->isAdmin() || $session->isTownAdmin() || $session->isKebeleAdmin())): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'certificate_management.php' ? 'active' : ''; ?>" href="certificate_management.php">
                                <i class="fa fa-cogs"></i> Manage Certificates
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_certificates.php' ? 'active' : ''; ?>" href="my_certificates.php">
                                <i class="fa fa-file-text"></i> My Certificates
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Main Content -->
                <div class="col-md-9 col-lg-10">
            <?php else: ?>
                <!-- Full Width Content -->
                <div class="col-12">
            <?php endif; ?>

            <div class="alert-container">
                <?php echo isset($session) ? $session->displayFlashMessage() : ''; ?>

                <?php if (isset($page_error) && !empty($page_error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
                <?php endif; ?>

                <?php if (isset($page_success) && !empty($page_success)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
                <?php endif; ?>
            </div>
