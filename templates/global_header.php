<!DOCTYPE html>
<html>
<head>
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' . SYSTEM_NAME : SYSTEM_NAME; ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (isset($security) && method_exists($security, 'generateCsrfToken')): ?>
    <meta name="csrf-token" content="<?php echo $security->generateCsrfToken(); ?>">
    <?php endif; ?>
    
    <?php if (isset($session) && method_exists($session, 'isLoggedIn') && $session->isLoggedIn()): ?>
    <input type="hidden" id="current-user-id" value="<?php echo $session->getUserId(); ?>">
    <input type="hidden" id="websocket-token" value="<?php echo generate_websocket_token($session->getUserId()); ?>">
    <?php endif; ?>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/modern-business.css" rel="stylesheet">
    <link href="font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <link href="css/global-styles.css" rel="stylesheet">
    <link href="css/custom-fixes.css" rel="stylesheet">
    <link href="css/form-styles.css" rel="stylesheet"><!-- Global form styling -->
    <link href="css/notification-styles.css" rel="stylesheet"><!-- Notification styling -->
    <link href="css/responsive-enhancements.css" rel="stylesheet"><!-- Responsive enhancements -->
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link href="<?php echo htmlspecialchars($css); ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
    <style>
        /* Notification Styles */
        #notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            font-size: 0.7rem;
            padding: 0.25rem 0.4rem;
            margin-top: -5px;
            margin-right: -5px;
        }
        
        #notification-container {
            width: 350px;
            padding: 0;
        }
        
        #notification-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .dropdown-header {
            background-color: #f8f9fa;
            padding: 0.75rem 1rem;
            font-weight: bold;
        }
        
        .dropdown-item.unread {
            background-color: #e8f4ff;
            border-left: 3px solid #007bff;
        }
        
        .notification-content {
            padding: 5px 0;
        }
        
        .notification-title {
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .notification-message {
            font-size: 0.9rem;
            margin-bottom: 3px;
            color: #555;
        }
        
        .notification-time {
            font-size: 0.8rem;
            color: #888;
        }
        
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
        /* Navbar container positioning */
        .navbar {
            position: relative;
            z-index: 1030; /* High z-index to ensure dropdowns appear above content */
        }

        /* Dropdown menu styling */
        .dropdown-menu {
            border-radius: 0.25rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border: none;
            margin-top: 0;
            display: none; /* Hidden by default */
            z-index: 1031; /* Higher than navbar */
            position: absolute;
            min-width: 250px; /* Wider dropdown */
            padding: 0.5rem 0;
            background-color: #fff;
            border: 1px solid rgba(0,0,0,0.15);
        }

        /* Dropdown menu when shown */
        .dropdown-menu.show {
            display: block !important;
        }
        .dropdown-item {
            padding: 0.7rem 1.5rem;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            margin: 2px 0;
            white-space: nowrap;
        }
        .dropdown-item:hover {
            background-color: #f1f8ff;
            border-left: 3px solid #007bff;
            transform: translateX(5px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            color: #007bff;
            font-weight: 500;
        }
        .dropdown-item.active {
            background-color: #e8f4ff;
            border-left: 3px solid #007bff;
            color: #007bff;
            font-weight: 500;
        }
        .dropdown-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        /* Fix for dropdown on hover */
        @media (min-width: 992px) {
            /* Container for dropdown to ensure proper positioning */
            .navbar .dropdown {
                position: relative;
            }

            /* Show dropdown on hover */
            .navbar .dropdown:hover .dropdown-menu {
                display: block;
            }

            /* Position dropdown menu */
            .navbar .dropdown .dropdown-menu {
                margin-top: 0;
                left: auto;
            }

            /* Ensure dropdown extends beyond navbar */
            .navbar-nav .dropdown-menu {
                position: absolute;
                float: none;
            }
        }

        /* Main Content Styles */
        .main-content {
            position: relative;
            z-index: 1020; /* Lower than navbar */
            min-height: 500px;
            padding: 30px 0;
        }

        /* Navigation spacing */
        .navbar-nav .nav-item {
            margin-left: 5px;
        }

        /* Ensure navbar items are properly aligned */
        .navbar-nav {
            align-items: center;
        }

        /* System name styling */
        .navbar-brand {
            margin-right: 20px;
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

    <!-- Additional CSS for dropdown fix -->
    <style>
        /* Enhanced dropdown styling */
        .dropdown-menu {
            display: none;
            position: absolute;
            z-index: 1031;
            min-width: 250px;
            padding: 0.5rem 0;
            margin: 0;
            background-color: #fff;
            border: 1px solid rgba(0,0,0,0.15);
            border-radius: 0.25rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Show dropdown when active */
        .dropdown-menu.show {
            display: block !important;
        }

        /* Dropdown item styling */
        .dropdown-item {
            display: block;
            width: 100%;
            padding: 0.7rem 1.5rem;
            clear: both;
            text-align: inherit;
            white-space: normal;
            background-color: transparent;
            border: 0;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            cursor: pointer;
        }

        /* Dropdown item hover effect */
        .dropdown-item:hover, .dropdown-item:focus {
            background-color: #f1f8ff;
            border-left: 3px solid #007bff;
            transform: translateX(5px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            color: #007bff;
            font-weight: 500;
            text-decoration: none;
        }

        /* Active dropdown item */
        .dropdown-item.active {
            background-color: #e8f4ff;
            border-left: 3px solid #007bff;
            color: #007bff;
            font-weight: 500;
        }

        /* Fix for navbar */
        .navbar {
            position: relative;
            z-index: 1030;
            overflow: visible;
        }

        /* Fix for navbar collapse */
        .navbar-collapse {
            overflow: visible;
        }

        /* Fix for dropdown container */
        .dropdown {
            position: relative;
        }

        /* Fix for dropdown positioning */
        .navbar .dropdown-menu {
            top: 100%;
            margin-top: 0;
        }

        /* Fix for main content */
        .main-content {
            position: relative;
            z-index: 1020;
            margin-top: 20px;
        }

        /* Fix for body */
        body {
            overflow-x: visible;
        }
    </style>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.min.js"></script>

    <!-- Modal initialization -->
    <script>
        $(document).ready(function() {
            // Initialize Bootstrap modals
            $('.modal').modal({
                show: false,
                backdrop: 'static'
            });

            // Make dropdown items work
            $('.dropdown-item').on('click', function(e) {
                var href = $(this).attr('href');
                if (href && href !== '#') {
                    e.preventDefault();
                    window.location.href = href;
                }
            });
        });
    </script>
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

            <!-- System name after logo -->
            <div class="navbar-brand d-none d-lg-block">
                <span style="display: inline-block; background-color: rgba(255,255,255,0.3); padding: 8px 15px; border-radius: 8px; box-shadow: 0 3px 8px rgba(0,0,0,0.2); font-size: 1.4rem; font-weight: 600; letter-spacing: 1px; vertical-align: middle;">
                    <?php
                    // Display the full system name without abbreviations
                    echo defined('SITE_NAME') ? SITE_NAME : (defined('SYSTEM_NAME') ? SYSTEM_NAME : 'Civil and Vital Event Registration System');
                    ?>
                </span>
            </div>

            <!-- Navigation items -->
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <!-- All navigation items aligned to the right -->
                <ul class="navbar-nav ml-auto">
                    <!-- Main navigation links -->
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="index.php"><i class="fa fa-home fa-lg"></i> Home</a>
                    </li>

                    <?php if (!isset($session) || !is_object($session) || !method_exists($session, 'isLoggedIn') || !$session->isLoggedIn()): ?>
                    <!-- Registration Dropdown for Non-Logged-In Users -->
                    <li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['birth_registration_form.php', 'death_registration_form.php', 'marriage_registration_form.php', 'divorce_registration_form.php']) ? 'active' : ''; ?>">
                        <a class="nav-link dropdown-toggle" href="#" id="publicRegistrationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-file-text fa-lg"></i> Registration
                        </a>
                        <div class="dropdown-menu" aria-labelledby="publicRegistrationDropdown">
                            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                <i class="fa fa-child text-primary"></i> Birth Registration
                            </a>
                            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                <i class="fa fa-plus-square text-danger"></i> Death Registration
                            </a>
                            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                <i class="fa fa-heart text-success"></i> Marriage Registration
                            </a>
                            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                <i class="fa fa-chain-broken text-warning"></i> Divorce Registration
                            </a>
                        </div>
                    </li>
                    <?php endif; ?>

                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'about_system.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="about_system.php"><i class="fa fa-info-circle fa-lg"></i> About</a>
                    </li>
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="contact.php"><i class="fa fa-envelope fa-lg"></i> Contact</a>
                    </li>
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'user_guide.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="user_guide.php"><i class="fa fa-book fa-lg"></i> User Guide</a>
                    </li>
                    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'system_documentation.php' ? 'active' : ''; ?>">
                        <a class="nav-link" href="system_documentation.php"><i class="fa fa-file-text fa-lg"></i> Documentation</a>
                    </li>

                    <?php if (isset($session) && is_object($session) && method_exists($session, 'isLoggedIn') && $session->isLoggedIn()): ?>
                        <?php if (isset($session) && method_exists($session, 'isAdmin') && $session->isAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="admin_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php elseif (isset($session) && method_exists($session, 'isTownAdmin') && $session->isTownAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'town_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="town_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php elseif (isset($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'kebele_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="kebele_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'resident_dashboard.php' ? 'active' : ''; ?>">
                                <a class="nav-link" href="resident_dashboard.php"><i class="fa fa-tachometer fa-lg"></i> Dashboard</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['birth_registration.php', 'death_registration.php', 'marriage_registration.php', 'divorce_registration.php', 'birth_registration_form.php', 'death_registration_form.php', 'marriage_registration_form.php', 'divorce_registration_form.php', 'pending_verifications.php', 'verified_registrations.php']) ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#" id="registrationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-file-text fa-lg"></i> Registration
                            </a>
                            <div class="dropdown-menu" aria-labelledby="registrationDropdown">
                                <?php if (isset($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
                                    <!-- Kebele Admin Registration Links -->
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                        <i class="fa fa-child text-primary"></i> Birth Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                        <i class="fa fa-plus-square text-danger"></i> Death Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                        <i class="fa fa-heart text-success"></i> Marriage Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                        <i class="fa fa-chain-broken text-warning"></i> Divorce Registration
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'pending_verifications.php' ? 'active' : ''; ?>" href="pending_verifications.php">
                                        <i class="fa fa-clock-o text-warning"></i> Pending Verifications
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'verified_registrations.php' ? 'active' : ''; ?>" href="verified_registrations.php">
                                        <i class="fa fa-check text-success"></i> Verified Registrations
                                    </a>
                                <?php elseif (isset($session) && method_exists($session, 'isResident') && $session->isResident()): ?>
                                    <!-- Resident Registration Links -->
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                        <i class="fa fa-child text-primary"></i> Birth Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                        <i class="fa fa-plus-square text-danger"></i> Death Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                        <i class="fa fa-heart text-success"></i> Marriage Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                        <i class="fa fa-chain-broken text-warning"></i> Divorce Registration
                                    </a>
                                <?php else: ?>
                                    <!-- Admin and Town Admin Registration Links -->
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                        <i class="fa fa-child text-primary"></i> Birth Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                        <i class="fa fa-plus-square text-danger"></i> Death Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                        <i class="fa fa-heart text-success"></i> Marriage Registration
                                    </a>
                                    <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                        <i class="fa fa-chain-broken text-warning"></i> Divorce Registration
                                    </a>
                                <?php endif; ?>
                            </div>
                        </li>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="certificatesDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-certificate fa-lg"></i> Certificates
                            </a>
                            <div class="dropdown-menu" aria-labelledby="certificatesDropdown">
                                <?php if (isset($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
                                    <!-- Kebele Admin Certificate Links -->
                                    <a class="dropdown-item" href="certificate.php?type=birth"><i class="fa fa-child text-primary"></i> Birth Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=death"><i class="fa fa-plus-square text-danger"></i> Death Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=marriage"><i class="fa fa-heart text-success"></i> Marriage Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=divorce"><i class="fa fa-chain-broken text-warning"></i> Divorce Certificate</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="certificate_requests.php"><i class="fa fa-list"></i> Certificate Requests</a>
                                    <a class="dropdown-item" href="certificate_management.php"><i class="fa fa-cogs"></i> Manage Certificates</a>
                                <?php elseif (isset($session) && method_exists($session, 'isResident') && $session->isResident()): ?>
                                    <!-- Resident Certificate Links -->
                                    <a class="dropdown-item" href="certificate_request.php?type=birth"><i class="fa fa-child text-primary"></i> Request Birth Certificate</a>
                                    <a class="dropdown-item" href="certificate_request.php?type=death"><i class="fa fa-plus-square text-danger"></i> Request Death Certificate</a>
                                    <a class="dropdown-item" href="certificate_request.php?type=marriage"><i class="fa fa-heart text-success"></i> Request Marriage Certificate</a>
                                    <a class="dropdown-item" href="certificate_request.php?type=divorce"><i class="fa fa-chain-broken text-warning"></i> Request Divorce Certificate</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="my_certificates.php"><i class="fa fa-file-text"></i> My Certificates</a>
                                <?php else: ?>
                                    <!-- Admin and Town Admin Certificate Links -->
                                    <a class="dropdown-item" href="certificate.php?type=birth"><i class="fa fa-child text-primary"></i> Birth Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=death"><i class="fa fa-plus-square text-danger"></i> Death Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=marriage"><i class="fa fa-heart text-success"></i> Marriage Certificate</a>
                                    <a class="dropdown-item" href="certificate.php?type=divorce"><i class="fa fa-chain-broken text-warning"></i> Divorce Certificate</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="certificate.php"><i class="fa fa-certificate"></i> Generate Certificate</a>
                                    <a class="dropdown-item" href="certificate_management.php"><i class="fa fa-cogs"></i> Manage Certificates</a>
                                <?php endif; ?>
                            </div>
                        </li>

                        <?php if (isset($session) && is_object($session) && method_exists($session, 'isAdmin') && $session->isAdmin()): ?>
                            <!-- Admin Administration Menu -->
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
                                    <a class="dropdown-item" href="system_settings.php"><i class="fa fa-wrench"></i> System Settings</a>
                                    <a class="dropdown-item" href="system_test.php"><i class="fa fa-check-square"></i> System Test</a>
                                    <a class="dropdown-item" href="system_integrations.php"><i class="fa fa-plug"></i> System Integrations</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="validate_database.php"><i class="fa fa-database"></i> Validate Database</a>
                                </div>
                            </li>
                        <?php elseif (isset($session) && is_object($session) && method_exists($session, 'isTownAdmin') && $session->isTownAdmin()): ?>
                            <!-- Town Admin Administration Menu -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="townAdminDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-cogs fa-lg"></i> Administration
                                </a>
                                <div class="dropdown-menu" aria-labelledby="townAdminDropdown">
                                    <a class="dropdown-item" href="user_management.php"><i class="fa fa-users"></i> User Management</a>
                                    <a class="dropdown-item" href="kebele_management.php"><i class="fa fa-map-marker"></i> Kebele Management</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="reports.php"><i class="fa fa-bar-chart"></i> Reports</a>
                                </div>
                            </li>
                        <?php elseif (isset($session) && is_object($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
                            <!-- Kebele Admin Administration Menu -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="kebeleAdminDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-cogs fa-lg"></i> Administration
                                </a>
                                <div class="dropdown-menu" aria-labelledby="kebeleAdminDropdown">
                                    <a class="dropdown-item" href="resident_management.php"><i class="fa fa-users"></i> Resident Management</a>
                                    <a class="dropdown-item" href="kebele_reports.php"><i class="fa fa-bar-chart"></i> Reports</a>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Login/User Menu -->
                    <?php if (isset($session) && is_object($session) && method_exists($session, 'isLoggedIn') && $session->isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="notificationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-bell"></i>
                                <?php
                                $unread_count = 0;
                                if (isset($notification_manager) && isset($session) && $session->isLoggedIn()) {
                                    $unread_count = $notification_manager->getUnreadCount($session->getUserId());
                                }
                                ?>
                                <span class="badge badge-danger" id="notification-badge" style="<?php echo $unread_count > 0 ? '' : 'display: none;'; ?>"><?php echo $unread_count; ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="notificationDropdown" id="notification-container">
                                <div class="dropdown-header d-flex justify-content-between align-items-center">
                                    <span>Notifications</span>
                                    <a href="#" id="mark-all-read" class="text-primary small">Mark all as read</a>
                                </div>
                                <div class="dropdown-divider"></div>
                                <div id="notification-list" style="max-height: 300px; overflow-y: auto;">
                                    <?php
                                    if (isset($notification_manager) && isset($session) && $session->isLoggedIn()) {
                                        $notifications = $notification_manager->getForUser($session->getUserId(), 5);
                                        if (!empty($notifications)) {
                                            foreach ($notifications as $notification) {
                                                $unread_class = $notification['is_read'] ? '' : 'unread';
                                                $link = $notification['link'] ?: '#';
                                                echo '<a class="dropdown-item ' . $unread_class . '" href="' . htmlspecialchars($link) . '" data-notification-id="' . $notification['notification_id'] . '">';
                                                echo '<div class="notification-content">';
                                                echo '<div class="notification-title">' . htmlspecialchars($notification['title']) . '</div>';
                                                echo '<div class="notification-message">' . htmlspecialchars($notification['message']) . '</div>';
                                                echo '<div class="notification-time small text-muted">' . date('M j, Y g:i A', strtotime($notification['created_at'])) . '</div>';
                                                echo '</div>';
                                                echo '</a>';
                                            }
                                        } else {
                                            echo '<div class="dropdown-item text-center">No notifications</div>';
                                        }
                                    } else {
                                        echo '<div class="dropdown-item text-center">No notifications</div>';
                                    }
                                    ?>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-center" href="notifications.php">View all notifications</a>
                            </div>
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
            <?php if (isset($session) && is_object($session) && method_exists($session, 'isLoggedIn') && $session->isLoggedIn() && isset($show_sidebar) && $show_sidebar): ?>
                <!-- Sidebar -->
                <div class="col-md-3 col-lg-2 d-none d-md-block sidebar">
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($session->getUserName()); ?></div>
                        <div class="user-role"><?php echo htmlspecialchars(ucfirst($session->getUserType())); ?></div>
                    </div>

                    <ul class="nav flex-column">
                        <?php if (isset($session) && is_object($session) && method_exists($session, 'isAdmin') && $session->isAdmin()): ?>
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

                        <?php elseif (isset($session) && is_object($session) && method_exists($session, 'isTownAdmin') && $session->isTownAdmin()): ?>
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

                        <?php elseif (isset($session) && is_object($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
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
                        <?php if (isset($session) && method_exists($session, 'isResident') && $session->isResident()): ?>
                            <!-- Resident Registration Links -->
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                    <i class="fa fa-child"></i> Birth Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                    <i class="fa fa-plus-square"></i> Death Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                    <i class="fa fa-heart"></i> Marriage Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                    <i class="fa fa-chain-broken"></i> Divorce Registration
                                </a>
                            </li>
                        <?php else: ?>
                            <!-- Admin, Town Admin, and Kebele Admin Registration Links -->
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'birth_registration_form.php' ? 'active' : ''; ?>" href="birth_registration_form.php">
                                    <i class="fa fa-child"></i> Birth Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'death_registration_form.php' ? 'active' : ''; ?>" href="death_registration_form.php">
                                    <i class="fa fa-plus-square"></i> Death Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'marriage_registration_form.php' ? 'active' : ''; ?>" href="marriage_registration_form.php">
                                    <i class="fa fa-heart"></i> Marriage Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'divorce_registration_form.php' ? 'active' : ''; ?>" href="divorce_registration_form.php">
                                    <i class="fa fa-chain-broken"></i> Divorce Registration
                                </a>
                            </li>

                            <?php if (isset($session) && method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()): ?>
                                <!-- Kebele Admin Additional Registration Links -->
                                <li class="nav-item">
                                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'pending_verifications.php' ? 'active' : ''; ?>" href="pending_verifications.php">
                                        <i class="fa fa-clock-o"></i> Pending Verifications
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'verified_registrations.php' ? 'active' : ''; ?>" href="verified_registrations.php">
                                        <i class="fa fa-check"></i> Verified Registrations
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <li class="nav-header">Reports</li>
                        <?php if (isset($session) && method_exists($session, 'isResident') && $session->isResident()): ?>
                        <!-- Resident Report Links -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'birth' ? 'active' : ''; ?>" href="reports.php?type=birth">
                                <i class="fa fa-bar-chart"></i> Birth Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'death' ? 'active' : ''; ?>" href="reports.php?type=death">
                                <i class="fa fa-bar-chart"></i> Death Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'marriage' ? 'active' : ''; ?>" href="reports.php?type=marriage">
                                <i class="fa fa-bar-chart"></i> Marriage Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'divorce' ? 'active' : ''; ?>" href="reports.php?type=divorce">
                                <i class="fa fa-bar-chart"></i> Divorce Reports
                            </a>
                        </li>
                        <?php else: ?>
                        <!-- Admin, Town Admin, and Kebele Admin Report Links -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'summary' ? 'active' : ''; ?>" href="reports.php?type=summary">
                                <i class="fa fa-bar-chart"></i> Summary Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'birth' ? 'active' : ''; ?>" href="reports.php?type=birth">
                                <i class="fa fa-child"></i> Birth Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'death' ? 'active' : ''; ?>" href="reports.php?type=death">
                                <i class="fa fa-plus-square"></i> Death Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'marriage' ? 'active' : ''; ?>" href="reports.php?type=marriage">
                                <i class="fa fa-heart"></i> Marriage Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'divorce' ? 'active' : ''; ?>" href="reports.php?type=divorce">
                                <i class="fa fa-chain-broken"></i> Divorce Reports
                            </a>
                        </li>
                        <?php if (isset($session) && (method_exists($session, 'isAdmin') && $session->isAdmin()) || (method_exists($session, 'isTownAdmin') && $session->isTownAdmin())): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' && isset($_GET['type']) && $_GET['type'] == 'users' ? 'active' : ''; ?>" href="reports.php?type=users">
                                <i class="fa fa-users"></i> User Reports
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php endif; ?>

                        <li class="nav-header">Certificates</li>
                        <?php if (isset($session) && method_exists($session, 'isResident') && $session->isResident()): ?>
                        <!-- Resident Certificate Links -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'certificate_request.php' ? 'active' : ''; ?>" href="certificate_request.php">
                                <i class="fa fa-certificate"></i> Request Certificate
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_certificates.php' ? 'active' : ''; ?>" href="my_certificates.php">
                                <i class="fa fa-file-text"></i> My Certificates
                            </a>
                        </li>
                        <?php else: ?>
                        <!-- Admin, Town Admin, and Kebele Admin Certificate Links -->
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'certificate.php' ? 'active' : ''; ?>" href="certificate.php">
                                <i class="fa fa-certificate"></i> Generate Certificate
                            </a>
                        </li>
                        <?php if (isset($session) && is_object($session) &&
                                 ((method_exists($session, 'isAdmin') && $session->isAdmin()) ||
                                  (method_exists($session, 'isTownAdmin') && $session->isTownAdmin()) ||
                                  (method_exists($session, 'isKebeleAdmin') && $session->isKebeleAdmin()))): ?>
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
                        <?php endif; ?>

                        <li class="nav-header">Help & Resources</li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'user_guide.php' ? 'active' : ''; ?>" href="user_guide.php">
                                <i class="fa fa-book"></i> User Guide
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'system_documentation.php' ? 'active' : ''; ?>" href="system_documentation.php">
                                <i class="fa fa-file-text"></i> Documentation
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
                <?php
                // Safely check for session and display flash messages
                if (isset($session) && is_object($session) && method_exists($session, 'displayFlashMessage')) {
                    echo $session->displayFlashMessage();
                }
                ?>

                <?php if (isset($page_error) && !empty($page_error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($page_error); ?></div>
                <?php endif; ?>

                <?php if (isset($page_success) && !empty($page_success)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($page_success); ?></div>
                <?php endif; ?>
            </div>
