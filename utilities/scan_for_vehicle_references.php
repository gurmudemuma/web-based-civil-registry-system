<?php
/**
 * Scan for Vehicle References
 * 
 * This script scans all PHP files for references to the legacy vehicle registration system.
 */

// Define terms to search for
$search_terms = [
    'vehicle',
    'vehicles',
    'owner',
    'owners',
    'violation',
    'violations',
    'payment',
    'payments',
    'city_admin',
    'City_admin',
    'citynavbar'
];

// Initialize arrays to track results
$files_with_references = [];
$total_references = 0;

// Check if running in command line
$is_cli = (php_sapi_name() === 'cli');

// Function to output message based on environment
function output_message($message) {
    global $is_cli;
    if ($is_cli) {
        echo $message . PHP_EOL;
    } else {
        echo htmlspecialchars($message) . '<br>';
    }
}

// Function to recursively get all PHP files
function get_php_files($dir) {
    $php_files = [];
    
    // Skip these directories
    $skip_dirs = ['.git', 'vendor', 'node_modules'];
    
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || in_array($file, $skip_dirs)) {
                continue;
            }
            
            $path = $dir . '/' . $file;
            
            if (is_dir($path)) {
                $php_files = array_merge($php_files, get_php_files($path));
            } elseif (pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                $php_files[] = $path;
            }
        }
    }
    
    return $php_files;
}

// Get all PHP files
$php_files = get_php_files('.');

output_message("Found " . count($php_files) . " PHP files to scan.");

// Scan each file for references
foreach ($php_files as $file) {
    // Skip the current script
    if (basename($file) === basename(__FILE__)) {
        continue;
    }
    
    // Skip scripts specifically designed to handle deprecated terms
    if (strpos($file, 'deprecated') !== false || 
        strpos($file, 'remove_') !== false || 
        strpos($file, 'scan_for_') !== false) {
        continue;
    }
    
    $content = file_get_contents($file);
    $file_references = [];
    
    foreach ($search_terms as $term) {
        // Count occurrences of the term
        $count = substr_count(strtolower($content), strtolower($term));
        
        if ($count > 0) {
            $file_references[$term] = $count;
            $total_references += $count;
        }
    }
    
    if (!empty($file_references)) {
        $files_with_references[$file] = $file_references;
    }
}

// Output results
output_message("\n=== Scan Results ===");
output_message("Total PHP files scanned: " . count($php_files));
output_message("Files with references to vehicle registration: " . count($files_with_references));
output_message("Total references found: " . $total_references);

if (!empty($files_with_references)) {
    output_message("\n=== Files with References ===");
    
    foreach ($files_with_references as $file => $references) {
        output_message("\nFile: " . $file);
        
        foreach ($references as $term => $count) {
            output_message("  - '$term': $count occurrences");
        }
    }
}

// If running in browser, provide a more user-friendly output
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Scan for Vehicle References</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
                line-height: 1.6;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
            }
            h1 {
                color: #333;
            }
            .file {
                margin-bottom: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
            .file-name {
                font-weight: bold;
                color: #0066cc;
            }
            .term {
                margin-left: 20px;
            }
            .summary {
                margin-top: 20px;
                padding: 10px;
                background-color: #f5f5f5;
                border-radius: 5px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Scan for Vehicle References</h1>
            
            <div class="summary">
                <h2>Summary</h2>
                <p>Total PHP files scanned: <?php echo count($php_files); ?></p>
                <p>Files with references to vehicle registration: <?php echo count($files_with_references); ?></p>
                <p>Total references found: <?php echo $total_references; ?></p>
            </div>
            
            <?php if (!empty($files_with_references)): ?>
                <h2>Files with References</h2>
                
                <?php foreach ($files_with_references as $file => $references): ?>
                    <div class="file">
                        <div class="file-name"><?php echo htmlspecialchars($file); ?></div>
                        <ul>
                            <?php foreach ($references as $term => $count): ?>
                                <li class="term">'<?php echo htmlspecialchars($term); ?>': <?php echo $count; ?> occurrences</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="summary">
                    <h2>No References Found</h2>
                    <p>No references to vehicle registration were found in the scanned files.</p>
                </div>
            <?php endif; ?>
            
            <p><a href="index.php">Return to Home</a></p>
        </div>
    </body>
    </html>
    <?php
}
?>
