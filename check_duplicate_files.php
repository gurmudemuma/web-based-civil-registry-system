<?php
/**
 * Check Duplicate Files
 * 
 * This script identifies duplicate or similar files in the system.
 * For security reasons, this file should be deleted after use.
 */

// Set error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Function to calculate similarity between two strings
function calculateSimilarity($str1, $str2) {
    $str1 = preg_replace('/\s+/', ' ', trim($str1));
    $str2 = preg_replace('/\s+/', ' ', trim($str2));
    
    similar_text($str1, $str2, $percent);
    return $percent;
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
$duplicate_files = [];
$removed_files = [];
$failed_files = [];
$similarity_threshold = 90; // Default similarity threshold (90%)

// Scan for duplicate files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'scan') {
    $similarity_threshold = isset($_POST['similarity_threshold']) ? (int)$_POST['similarity_threshold'] : 90;
    
    // Get all PHP files in the current directory and subdirectories
    $all_files = scanDirectoryRecursively('.');
    
    // Filter to only include PHP files and other relevant file types
    $relevant_files = array_filter($all_files, function($file) {
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        return in_array($extension, ['php', 'html', 'js', 'css']);
    });
    
    // Read file contents
    $file_contents = [];
    foreach ($relevant_files as $file) {
        $file_contents[$file] = file_get_contents($file);
    }
    
    // Compare files for similarity
    foreach ($file_contents as $file1 => $content1) {
        foreach ($file_contents as $file2 => $content2) {
            // Skip comparing a file with itself
            if ($file1 === $file2) {
                continue;
            }
            
            // Skip if this pair has already been checked
            $pair_key = ($file1 < $file2) ? "$file1|$file2" : "$file2|$file1";
            if (isset($duplicate_files[$pair_key])) {
                continue;
            }
            
            // Calculate similarity
            $similarity = calculateSimilarity($content1, $content2);
            
            // If similarity is above threshold, add to duplicate files
            if ($similarity >= $similarity_threshold) {
                $duplicate_files[$pair_key] = [
                    'file1' => $file1,
                    'file2' => $file2,
                    'similarity' => $similarity
                ];
            }
        }
    }
}

// Remove selected files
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
    <title>Check Duplicate Files</title>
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
        .similarity {
            font-weight: bold;
        }
        input[type="number"] {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 80px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Check Duplicate Files</h1>
        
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
            <h2>Scan for Duplicate Files</h2>
            <p>Set the similarity threshold and click the button below to scan for duplicate files in the system:</p>
            
            <form method="post" action="">
                <input type="hidden" name="action" value="scan">
                
                <div style="margin-bottom: 10px;">
                    <label for="similarity_threshold">Similarity Threshold (%):</label>
                    <input type="number" id="similarity_threshold" name="similarity_threshold" value="<?php echo $similarity_threshold; ?>" min="50" max="100">
                </div>
                
                <button type="submit" class="btn">Scan for Duplicate Files</button>
            </form>
        </div>
        
        <?php if (!empty($duplicate_files)): ?>
            <div class="section">
                <h2>Duplicate Files Found</h2>
                <p>The following files are similar (<?php echo $similarity_threshold; ?>% or higher similarity):</p>
                
                <form method="post" action="">
                    <input type="hidden" name="action" value="remove">
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Select</th>
                                <th>File 1</th>
                                <th>File 2</th>
                                <th>Similarity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($duplicate_files as $pair): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_files[]" value="<?php echo htmlspecialchars($pair['file1']); ?>" class="file-checkbox"> File 1<br>
                                        <input type="checkbox" name="selected_files[]" value="<?php echo htmlspecialchars($pair['file2']); ?>" class="file-checkbox"> File 2
                                    </td>
                                    <td><?php echo htmlspecialchars($pair['file1']); ?></td>
                                    <td><?php echo htmlspecialchars($pair['file2']); ?></td>
                                    <td class="similarity"><?php echo number_format($pair['similarity'], 2); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <button type="submit" class="btn btn-danger">Remove Selected Files</button>
                </form>
            </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'scan'): ?>
            <div class="section">
                <h2>No Duplicate Files Found</h2>
                <p>No duplicate files with similarity of <?php echo $similarity_threshold; ?>% or higher were found in the system.</p>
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
