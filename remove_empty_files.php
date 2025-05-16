<?php
/**
 * Remove Empty Files
 * 
 * This script identifies and removes files with zero content (empty files).
 * For security reasons, this file should be deleted after use.
 */

// Set error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Function to check if a file is empty
function isFileEmpty($path) {
    if (!file_exists($path)) {
        return false; // File doesn't exist
    }
    
    $content = file_get_contents($path);
    
    // Check if file is completely empty
    if (empty($content)) {
        return true;
    }
    
    // Check if file only contains whitespace
    if (trim($content) === '') {
        return true;
    }
    
    // Check if file only contains PHP tags with no actual code
    if (trim($content) === '<?php' || trim($content) === '<?php ?>' || trim($content) === '<?php\n?>' || trim($content) === '<?php\r\n?>') {
        return true;
    }
    
    return false;
}

// Function to remove a file
function removeFile($path) {
    if (file_exists($path)) {
        return unlink($path);
    }
    return false;
}

// Function to scan directory recursively
function scanDirectoryRecursively($dir) {
    $result = [];
    $files = scandir($dir);
    
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        $path = $dir . '/' . $file;
        
        if (is_dir($path)) {
            $result = array_merge($result, scanDirectoryRecursively($path));
        } else {
            $result[] = $path;
        }
    }
    
    return $result;
}

// Process form submission
$empty_files = [];
$removed_files = [];
$failed_files = [];

// Scan for empty files
if ($_SERVER['REQUEST_METHOD'] === 'GET' || (isset($_POST['action']) && $_POST['action'] === 'scan')) {
    // Get all PHP files in the current directory and subdirectories
    $all_files = scanDirectoryRecursively('.');
    
    // Filter to only include PHP files and other relevant file types
    $relevant_files = array_filter($all_files, function($file) {
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        return in_array($extension, ['php', 'html', 'js', 'css']);
    });
    
    // Check each file to see if it's empty
    foreach ($relevant_files as $file) {
        if (isFileEmpty($file)) {
            $empty_files[] = $file;
        }
    }
}

// Remove selected empty files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove') {
    $selected_files = $_POST['selected_files'] ?? [];
    
    foreach ($selected_files as $file) {
        if (removeFile($file)) {
            $removed_files[] = $file;
        } else {
            $failed_files[] = $file;
        }
    }
}

// Start HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remove Empty Files</title>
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
        .select-all-container {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Remove Empty Files</h1>
        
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
            <h2>Scan for Empty Files</h2>
            <p>Click the button below to scan for empty files in the system:</p>
            
            <form method="post" action="">
                <input type="hidden" name="action" value="scan">
                <button type="submit" class="btn">Scan for Empty Files</button>
            </form>
        </div>
        
        <?php if (!empty($empty_files)): ?>
            <div class="section">
                <h2>Empty Files Found</h2>
                <p>The following files are empty or contain only PHP tags with no actual code:</p>
                
                <form method="post" action="">
                    <input type="hidden" name="action" value="remove">
                    
                    <div class="select-all-container">
                        <label>
                            <input type="checkbox" id="select-all"> Select All
                        </label>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Select</th>
                                <th>File</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($empty_files as $file): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_files[]" value="<?php echo htmlspecialchars($file); ?>" class="file-checkbox">
                                    </td>
                                    <td><?php echo htmlspecialchars($file); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <button type="submit" class="btn btn-danger">Remove Selected Files</button>
                </form>
            </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'scan'): ?>
            <div class="section">
                <h2>No Empty Files Found</h2>
                <p>No empty files were found in the system.</p>
            </div>
        <?php endif; ?>
        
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
        document.getElementById('select-all')?.addEventListener('change', function() {
            var checkboxes = document.getElementsByClassName('file-checkbox');
            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = this.checked;
            }
        });
    </script>
</body>
</html>
<?php
// End of file
?>
