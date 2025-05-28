<?php
/**
 * Cleanup Files
 *
 * This script helps remove non-operational files from the system.
 * For security reasons, this file should be deleted after use.
 */

// Set error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Define files to remove
$files_to_remove = [
    // Empty or Unused Files
    'about.php',
    'townnavbar.php',
    'city_certificate.php',
    'enhanced_index.php',
    'footer.php',
    'login_page.php',
    'run_sql_rebuild.php',
    'session_check.php',
    'test_login.php',
    'update_passwords.php',
    'userhead.php',
    'header.php',
    'navbar.php',
    'sidebar.php',
    'old_index.php',
    'old_login.php',

    // Legacy Files
    'birthreport.php',
    'deathreport.php',
    'delete_kadmin.php',
    'editbirth.php',
    'editdeath.php',
    'edit_resident.php',
    'town_admin.php',
    'city_dashboard.php',
    'city_management.php',
    'city_report.php',
    'city_settings.php',
    'city_users.php',

    // Debug/Fix Files
    'check_admin.php',
    'check_db.php',
    'cleanup.php',
    'contact_new.php',
    'db_fix.php',
    'debug_login.php',
    'debug_login_fixed.php',
    'direct_password_reset.php',
    'fix_admin_login.php',
    'legacy_password_reset.php',
    'reset_admin_credentials.php',
    'reset_admin_password.php',
    'test_password.php',
    'login_debug.php',
    'fix_redirect_function.php',
    'fix_admin_login_fixed.php',
    'system_inspector.php',
    'db_inspector.php',

    // Legacy C_ Files
    'C_birthreport.php',
    'C_deathreport.php',
    'C_divorcereport.php',
    'C_marriagereport.php',
    'C_pofile_setting.php',
    'C_profile.php',
    'C_res_view.php',
    'C_search.php',
    'C_searchbirth.php',
    'C_searchdeath.php',
    'C_searchdiv.php',
    'C_searchmarriage.php',
    'C_transferreport.php',
    'C_vew_detail.php',

    // Legacy DB Files
    'db/connection.php',
    'db/connection.php.new',
    'db/cvrs_db.sql',
    'db/old_connection.php',
    'db/old_db.sql',

    // Legacy Include Files
    'includes/error_handler.php',
    'includes/footer.php',
    'includes/navbar.php',
    'includes/session.php',
    'includes/old_security.php',
    'includes/old_session.php',
    'includes/old_functions.php',

    // Temporary Analysis Files
    'system_file_analysis.md',
    'final_system_analysis.md'
];

// Function to check if a file exists
function fileExists($path) {
    return file_exists($path);
}

// Function to remove a file
function removeFile($path) {
    if (file_exists($path)) {
        return unlink($path);
    }
    return false;
}

// Process form submission
$removed_files = [];
$failed_files = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'remove_files') {
        $selected_files = $_POST['selected_files'] ?? [];

        foreach ($selected_files as $file) {
            if (removeFile($file)) {
                $removed_files[] = $file;
            } else {
                $failed_files[] = $file;
            }
        }
    }
}

// Check which files exist
$file_status = [];
foreach ($files_to_remove as $file) {
    $file_status[$file] = fileExists($file);
}

// Start HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanup Files</title>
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
            margin-right: 5px;
        }
        .btn:hover {
            background-color: #45a049;
        }
        .btn-danger {
            background-color: #d9534f;
        }
        .btn-danger:hover {
            background-color: #c9302c;
        }
        form {
            margin-top: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .status-exists {
            color: green;
        }
        .status-not-exists {
            color: #999;
        }
        .select-all-container {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Cleanup Files</h1>

        <?php if (!empty($removed_files)): ?>
            <div class="success">
                <h3>Files Successfully Removed:</h3>
                <ul>
                    <?php foreach ($removed_files as $file): ?>
                        <li><?php echo htmlspecialchars($file); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($failed_files)): ?>
            <div class="error">
                <h3>Failed to Remove Files:</h3>
                <ul>
                    <?php foreach ($failed_files as $file): ?>
                        <li><?php echo htmlspecialchars($file); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="section">
            <h2>Non-operational Files</h2>
            <p>Select the files you want to remove from the system:</p>

            <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?php echo $security->generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="remove_files">

                <div class="select-all-container">
                    <label>
                        <input type="checkbox" id="select-all"> Select All Existing Files
                    </label>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>File</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($file_status as $file => $exists): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_files[]" value="<?php echo htmlspecialchars($file); ?>" <?php echo $exists ? '' : 'disabled'; ?> class="file-checkbox">
                                </td>
                                <td><?php echo htmlspecialchars($file); ?></td>
                                <td class="<?php echo $exists ? 'status-exists' : 'status-not-exists'; ?>">
                                    <?php echo $exists ? 'Exists' : 'Not Found'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <button type="submit" class="btn btn-danger">Remove Selected Files</button>
            </form>
        </div>

        <div class="section">
            <h2>Warning</h2>
            <div class="error">
                <p>This file contains functionality that permanently removes files from your system.</p>
                <p>Make sure you have a backup before removing any files.</p>
                <p>Delete this file immediately after use.</p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('select-all').addEventListener('change', function() {
            var checkboxes = document.getElementsByClassName('file-checkbox');
            for (var i = 0; i < checkboxes.length; i++) {
                if (!checkboxes[i].disabled) {
                    checkboxes[i].checked = this.checked;
                }
            }
        });
    </script>
</body>
</html>
<?php
// End of file
?>
